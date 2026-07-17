#!/bin/bash
set -e

WP="wp --path=/var/www/html --allow-root"

echo "Waiting for WordPress core files (written by the wordpress container)..."
until [ -f /var/www/html/wp-load.php ]; do
  sleep 3
done
echo "Core files found."

# Belt-and-suspenders: don't trust whatever DB_HOST the wordpress container's
# own entrypoint may have baked into wp-config.php (it can default to the
# placeholder host "mysql" if it doesn't see WORDPRESS_DB_HOST in time).
# Force it to the real service name here, unconditionally.
if [ -f /var/www/html/wp-config.php ]; then
  echo "wp-config.php exists, forcing DB_HOST to db:3306..."
  $WP config set DB_HOST "db:3306" --type=constant --quiet || true
else
  echo "No wp-config.php yet, creating it directly..."
  $WP config create \
    --dbname=wordpress \
    --dbuser=wordpress \
    --dbpass=wordpress \
    --dbhost=db:3306 \
    --skip-check
fi

echo "Waiting for database connection..."
until $WP db check 2>&1; do
  echo "  ...db not reachable yet, retrying in 3s"
  sleep 3
done
echo "Database is reachable."

# --- Core install with intentionally weak admin credentials ---
if ! $WP core is-installed; then
  $WP core install \
    --url="http://localhost:8080" \
    --title="HOBOCON // CTF Target" \
    --admin_user="admin" \
    --admin_password="admin123" \
    --admin_email="root@hobocon.local" \
    --skip-email
fi

# --- Insecure config knobs ---
$WP option update blog_public 1
$WP option update blogdescription "./conference --mode=train"
$WP rewrite structure '/%postname%/'
$WP option update default_comment_status open

# Rename the default "Uncategorized" category so posts read "Categorized as Hobocon2"
$WP term update category 1 --name="Hobocon2" --slug="hobocon2" || true

# Remove WordPress's default "Hello World!" post
HELLO_ID="$($WP post list --name=hello-world --post_type=post --field=ID)"
if [ -n "$HELLO_ID" ]; then
  $WP post delete "$HELLO_ID" --force
fi

# XML-RPC left enabled (default) -- useful for brute-force / amplification style challenges
# Directory listing left to Apache defaults (no .htaccess Options -Indexes)

# --- A deliberately vulnerable third-party plugin (real CVE), pinned to an old version ---
# WP File Manager 6.0-6.8 had an unauthenticated arbitrary file upload/execute bug
# (CVE-2020-25213, patched in 6.9). Using 6.0 specifically since it's a confirmed
# available release tag (matches the version used in the original public PoC).
$WP plugin install wp-file-manager --version=6.0 --activate || echo "wp-file-manager install failed, continuing"

# --- Our custom vuln pack (SQLi / XSS / LFI / upload playground) ---
$WP plugin activate ctf-vulnerable-plugin || echo "ctf-vulnerable-plugin activation failed, check it's mounted"

# --- SQLi flag table ---
$WP db query "CREATE TABLE IF NOT EXISTS wp_ctf_secrets (id INT PRIMARY KEY, flag VARCHAR(255));" || true
$WP db query "INSERT IGNORE INTO wp_ctf_secrets (id, flag) VALUES (1, 'HOBOCON{sq1_1nj3ct10n_1s_st1ll_a_th1ng}');" || true

# --- A second, low-priv user so brute force / priv-esc challenges are possible ---
$WP user create conductor conductor@hobocon.local --user_pass="password1" --role=subscriber || true

# --- Hidden bonus admin account, only reachable via the insecure security-
# question password reset (?ctf_action=reset_password). Password is random
# and never printed anywhere -- this account only exists to be recovered, not
# logged into directly.
if ! $WP user get hobo_admin --field=ID >/dev/null 2>&1; then
  $WP user create hobo_admin hobo_admin@hobocon.local --role=administrator --user_pass="$(openssl rand -base64 24)"
fi

# --- Community lore posts, seeded once (idempotent by slug), with explicit
# post_date to force a specific display order regardless of creation order or
# whether the post already existed from a prior run.
create_or_reorder_post() {
  local slug="$1"
  local title="$2"
  local file="$3"
  local date="$4"
  local id
  id="$($WP post list --name="$slug" --post_type=post --field=ID)"
  if [ -z "$id" ]; then
    $WP post create --post_title="$title" --post_name="$slug" \
      --post_content="$(cat "$file")" --post_status=publish --post_type=post \
      --post_date="$date"
  else
    $WP post update "$id" --post_title="$title" --post_date="$date" --post_content="$(cat "$file")"
  fi
}

if [ -d /seed-content ]; then
  # Dates set oldest-to-newest so the default (newest-first) blog listing
  # reads, after the sticky Welcome post: SecKC, SecDSM, BurbSec, ShmooCon.
  create_or_reorder_post "shmoocon" "Warm Welcome to Shmoo! Thanks for Riding Aboard With Us" /seed-content/shmoocon.html "2026-01-01 12:00:00"
  create_or_reorder_post "burbsec" "BurbSec: Suburbs, Beer, and Zero Sales Pitches" /seed-content/burbsec.html "2026-01-02 12:00:00"
  create_or_reorder_post "secdsm" "SecDSM: Des Moines Never Sleeps (on Patches)" /seed-content/secdsm.html "2026-01-03 12:00:00"
  create_or_reorder_post "seckc" "SecKC: Kansas City's Hacker Hive" /seed-content/seckc.html "2026-01-04 12:00:00"

  # Welcome Aboard is pinned as a sticky post so it's ALWAYS first, regardless
  # of post dates or whatever gets published later.
  WELCOME_SLUG="welcome-aboard"
  WELCOME_ID="$($WP post list --name="$WELCOME_SLUG" --post_type=post --field=ID)"
  if [ -z "$WELCOME_ID" ]; then
    WELCOME_ID="$($WP post create --post_title="Welcome Aboard to HOBOCON! #DFIU" \
      --post_name="$WELCOME_SLUG" --post_content="$(cat /seed-content/welcome.html)" \
      --post_status=publish --post_type=post --post_date="2026-01-05 12:00:00" --porcelain)"
  else
    $WP post update "$WELCOME_ID" --post_content="$(cat /seed-content/welcome.html)" --post_date="2026-01-05 12:00:00"
  fi
  if [ -n "$WELCOME_ID" ]; then
    $WP eval "stick_post($WELCOME_ID);"
  fi

  # --- Schedule page (a Page, not a Post, so it sits outside the blog flow) ---
  SCHEDULE_ID="$($WP post list --name="schedule" --post_type=page --field=ID)"
  if [ -z "$SCHEDULE_ID" ]; then
    $WP post create --post_title="Schedule" --post_name="schedule" \
      --post_content="$(cat /seed-content/schedule.html)" --post_status=publish --post_type=page
  else
    $WP post update "$SCHEDULE_ID" --post_content="$(cat /seed-content/schedule.html)"
  fi
else
  echo "No /seed-content mounted, skipping community posts."
fi

echo "=== Setup complete ==="
echo "Admin: admin / admin123 (root@hobocon.local)"
echo "Low-priv: conductor / password1 (conductor@hobocon.local)"
echo "Site: http://localhost:8080"
