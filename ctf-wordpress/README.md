# CTF WordPress Target

Intentionally vulnerable WordPress install for local CTF use, run with Docker Compose.

**Do not expose this to the internet or run it anywhere but an isolated local/lab network.** It has no real security by design.

## Prerequisites: installing Docker

You need Docker and Docker Compose before any of this will run.

**Windows** — Install [Docker Desktop for Windows](https://www.docker.com/products/docker-desktop/). Requires WSL2 (Docker Desktop's installer will prompt you to enable it if it isn't already). Docker Compose is bundled in.

**macOS** — Install [Docker Desktop for Mac](https://www.docker.com/products/docker-desktop/) (choose Apple Silicon or Intel build depending on your chip). Docker Compose is bundled in.

**Linux** — Install Docker Engine via your distro's package manager, or the official convenience script:
```bash
curl -fsSL https://get.docker.com | sh
```
Docker Compose v2 ships as the `docker compose` plugin on modern installs; if `docker compose version` doesn't work, install the `docker-compose-plugin` package separately (e.g. `sudo apt install docker-compose-plugin` on Debian/Ubuntu). You'll likely also want to add your user to the `docker` group so you don't need `sudo` for every command: `sudo usermod -aG docker $USER` (log out and back in after).

Verify the install on any platform with:
```bash
docker --version
docker compose version
```

**Architecture:** works natively on both amd64 and arm64 (Apple Silicon, arm64 Linux). The
official WordPress `php7.4-apache`/`cli` images are already multi-arch. The one incompatible
piece was `mysql:5.7`, which has no official arm64 build — this stack uses `mariadb:10.6`
instead, which is wire-compatible with MySQL, accepts the same `MYSQL_*` env vars, and ships
native arm64 images.

## Run it

```bash
docker compose up -d
```

First boot takes ~30-60s while the `wpcli` service installs WordPress, a real vulnerable
plugin version, and the custom vuln-pack plugin. Check progress with:

```bash
docker compose logs -f wpcli
```

Site: http://localhost:8080
Admin: `admin` / `admin123` (`root@hobocon.local`)
Low-priv user: `conductor` / `password1` (`conductor@hobocon.local`)

## Flags (spoilers — answer key for you, not for participants)

Every major vulnerability now yields a `HOBOCON{...}` flag on successful exploitation. The security-question *gatekeeper* answers (year/Bird.Law/moose) stay hashed in the plugin source so reading the file directly doesn't leak them — but the flags themselves are plaintext at their discovery point, since that's the reward.

<details>
  <summary>Flags found inside</summary>
  
| Flag | Found via |
|---|---|
| `HOBOCON{sq1_1nj3ct10n_1s_st1ll_a_th1ng}` | SQLi — UNION-based extraction from `wp_ctf_secrets` |
| `HOBOCON{r3fl3ct3d_xss_g0t_ya}` | XSS — reflect any `<script` tag through `?q=` |
| `HOBOCON{1_c4n_r34d_y0ur_f1l3s}` | LFI — path traversal to `flag_lfi.txt` one directory above `pages/` |
| `HOBOCON{unr3str1ct3d_up10ad_pwn}` | Upload → RCE — read `/var/www/flag_rce.txt` (outside webroot) via an uploaded webshell |
| `HOBOCON{sh3ll_3x3c_g0_brrr}` | Command injection — read `/var/www/flag_cmdi.txt` via the `ping` endpoint |
| `HOBOCON{tru5t_no_url}` | Open redirect — sent as an `X-Hobocon-Flag` response header when `url` points off-domain |
| `HOBOCON{1d0r_1s_n3v3r_0k}` | IDOR — included in every `?ctf_action=profile` response |
| `HOBOCON{1_pr0m0t3d_mys3lf}` | Broken access control — included on successful self-promotion to admin |
| `HOBOCON{n0_n0nc3_n0_pr0bl3m}` | CSRF — included on successful email change |
| `HOBOCON{b4ckup_f1l3s_ar3_f0r3v3r}` | Leaked backup file — sitting in `wp-config.php.bak` |
| `HOBOCON{s3cur1ty_qu3st10ns_ar3_a_myth}` | The full chain — IDOR → blog riddles → password reset → `hobo_admin` login |
| `HOBOCON{cv3_2020_25213_l3g3nds_n3v3r_d13}` | WP File Manager CVE-2020-25213 — read `/var/www/flag_wpfm.txt` via the connector exploit |

  
</details>

## Community lore posts (and a chained challenge)

Five blog posts are seeded automatically: a "Welcome Aboard" post (sponsor
thanks, schedule link, house jokes) — pinned as a **sticky post**, so it's
always first on the blog regardless of dates or whatever else gets
published later — plus SecKC, SecDSM, BurbSec, and a tribute to ShmooCon. Most are flavor — real facts about the security meetup
scene, written affectionately — but three of them double as an actual
challenge chain:

1. **IDOR** (`/?ctf_action=profile&user_id=`) lets you enumerate usernames by
   ID. Somewhere in there is `hobo_admin`, which is never advertised anywhere
   else on the site.
2. Each of the three posts (SecKC, BurbSec, ShmooCon) hides a small riddle
   whose answer feeds into the security questions on the password reset
   endpoint: a year, a phrase, and a Morse-code-wrapped Caesar cipher.
3. `/?ctf_action=reset_password` accepts a username plus answers to those
   three questions, with **no rate limiting and no email verification** —
   answer all three correctly and you set a brand-new password for
   `hobo_admin`, who happens to be an administrator.

So the intended path is: find the hidden username via IDOR → read the blog →
solve the three riddles → reset the password → full site takeover. It's a
soft introduction to chaining recon + a broken-auth bug, still using only
"typical" vulnerability classes.

## Hobocon branding

The login screen, admin dashboard, **and the public-facing site** are re-skinned
in a dark terminal/hacker theme (black background, green monospace accents,
uppercase headings with `#`/`>` prefixes) to match hobocon.com's ASCII-terminal
aesthetic — done via `mu-plugins/hobocon-branding.php`, so it's cosmetic only
and doesn't touch any of the vulnerable endpoints below. It applies broadly
(headings, links, buttons, blockquotes, form fields) so it should carry over
regardless of which theme is active, but a heavily custom theme may still need
a few selector tweaks.

I pulled this from the page's visible content and structure (box-drawing
characters, `root@hobocon:~#` prompts, `STATUS:` labels) rather than the
site's actual CSS, since my fetch tool only returns text/markdown, not
stylesheets, and I wasn't able to get a live browser screenshot this round
either. If you can grab the exact hex values (e.g. via browser dev tools →
inspect → computed styles) I'll swap them in for a pixel-accurate match.

Site title is "HOBOCON // CTF Target," tagline is `./conference --mode=train`,
and both accounts use `hobocon.local` placeholder emails (not the real
hobocon.com/seckc.org addresses) since this is a throwaway CTF box.

## First-boot troubleshooting

If you land on WordPress's own "Welcome" setup wizard instead of a working
login, the `wpcli` container's automation didn't finish before you connected.
Check `docker compose logs wpcli` — the script now waits for both the
WordPress files *and* a working DB connection before running `wp core
install`, but on a very slow first boot you may still need to `docker compose
down -v && docker compose up -d` once to get a clean run.

## What's vulnerable, and where

| Class | Location | Notes |
|---|---|---|
| SQL Injection | `/?ctf_action=lookup&id=` | Raw string concatenation into a `$wpdb` query, no `prepare()`. Add a `wp_ctf_secrets` table with a flag row if you want participants to pivot there. |
| Reflected XSS | `/?ctf_action=search&q=` | Unescaped echo of `$_GET['q']` into HTML. |
| Local File Inclusion | `/?ctf_action=view&page=` | No path whitelist/containment — reachable outside `pages/`, e.g. `../../../wp-config.php` (adjust path depth to your container layout). |
| Unrestricted file upload → RCE | `POST /?ctf_action=upload` (multipart field `file`) | No extension/MIME check; saved into `wp-content/uploads-unrestricted/`, which has `.htaccess` explicitly allowing PHP execution. |
| OS Command Injection | `/?ctf_action=ping&host=` | Unsanitized input passed to `shell_exec()`. |
| Open Redirect | `/?ctf_action=redirect&url=` | `wp_redirect()` with no allow-list — phishing/token-leak primitive. |
| IDOR | `/?ctf_action=profile&user_id=` | Returns any user's email/roles by ID, no ownership check, works unauthenticated. |
| Broken Access Control (priv-esc) | `/?ctf_action=promote&user_id=` | Grants admin role to any user ID — only checks *someone* is logged in, never checks the caller is themselves an admin. |
| CSRF | `POST /?ctf_action=update_email` (field `email`) | Changes the logged-in user's email with no nonce/referer check — classic "trick an admin into visiting a page" demo. |
| Leaked backup file | `wp-content/plugins/ctf-vulnerable-plugin/backup/` | `wp-config.php.bak` sitting in a directory with listing enabled — pure recon, no exploitation needed. |
| Insecure security questions (broken account recovery) | `/?ctf_action=reset_password` | A password-reset flow gated behind three "security questions" whose answers are sitting in plain sight on the site's own blog posts. No rate limiting, no email step. Resets the password for a hidden `hobo_admin` account whose username is never advertised — finding it is its own small step (hint: the IDOR endpoint above happily leaks usernames by ID). |
| Outdated plugin (real CVE) | WP File Manager 6.0, installed via `wp-cli` | Corresponds to CVE-2020-25213 (unauthenticated arbitrary file upload) in that plugin line (vulnerable 6.0-6.8, patched in 6.9). |
| Weak credentials | `admin` / `admin123`, `conductor` / `password1` | For brute-force / credential-based challenges. |
| Misconfiguration | `DISALLOW_FILE_EDIT` disabled, `WP_DEBUG` + display_errors on, XML-RPC left enabled | Useful for plugin/theme-editor RCE, info-leak, and `xmlrpc.php` amplification/brute-force scenarios. |

## Resetting

```bash
docker compose down -v   # wipes db + wp volumes for a clean re-run
docker compose up -d
```

## Teardown reminder

This stack should never be reused as a real site. When you're done with the CTF, `docker compose down -v` and discard it rather than repurposing the containers/volumes.
