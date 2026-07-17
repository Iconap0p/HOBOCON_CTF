<?php
/**
 * Plugin Name: CTF Vulnerable Plugin
 * Description: Intentionally insecure endpoints for a training CTF. DO NOT use on any
 *              internet-facing or production site. Each function below is deliberately
 *              broken in a single, well-known way -- drop your own flags into the
 *              marked spots.
 * Version: 1.0
 * Author: CTF Author
 */

if (!defined('ABSPATH')) exit;

// Register public-facing endpoints under /?ctf_action=...
add_action('init', function () {
    if (!isset($_GET['ctf_action'])) {
        return;
    }

    switch ($_GET['ctf_action']) {
        case 'lookup':
            ctf_vuln_sqli();
            break;
        case 'search':
            ctf_vuln_xss();
            break;
        case 'view':
            ctf_vuln_lfi();
            break;
        case 'upload':
            ctf_vuln_upload();
            break;
        case 'ping':
            ctf_vuln_command_injection();
            break;
        case 'redirect':
            ctf_vuln_open_redirect();
            break;
        case 'profile':
            ctf_vuln_idor();
            break;
        case 'promote':
            ctf_vuln_broken_access_control();
            break;
        case 'update_email':
            ctf_vuln_csrf();
            break;
        case 'reset_password':
            ctf_vuln_insecure_security_questions();
            break;
        default:
            break;
    }
    exit;
});

/**
 * --- SQL Injection ---
 * /?ctf_action=lookup&id=<value>
 * User input concatenated directly into the query. No prepare(), no sanitization.
 * Flag lives in a wp_ctf_secrets table seeded at setup time -- pull it out
 * with a UNION-based injection, e.g.
 * ?ctf_action=lookup&id=0 UNION SELECT id,flag,NULL FROM wp_ctf_secrets
 */
function ctf_vuln_sqli() {
    global $wpdb;
    $id = $_GET['id'] ?? '1';

    $query = "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE ID = $id";
    $results = $wpdb->get_results($query);

    header('Content-Type: application/json');
    echo json_encode($results);
}

/**
 * --- Reflected XSS ---
 * /?ctf_action=search&q=<value>
 * Raw, unescaped output of user input into HTML.
 */
function ctf_vuln_xss() {
    $q = $_GET['q'] ?? '';

    header('Content-Type: text/html');
    echo "<html><body>";
    echo "<h2>Search results for: {$q}</h2>";
    if (stripos($q, '<script') !== false) {
        echo "<!-- HOBOCON{r3fl3ct3d_xss_g0t_ya} -->";
    }
    echo "<p>No results found.</p>";
    echo "</body></html>";
}

/**
 * --- Local File Inclusion ---
 * /?ctf_action=view&page=<value>
 * User-controlled path passed straight into include(), no whitelist or
 * basename()/realpath() containment check.
 */
function ctf_vuln_lfi() {
    $base = plugin_dir_path(__FILE__) . 'pages/';
    $page = $_GET['page'] ?? 'home.php';

    $target = $base . $page;

    header('Content-Type: text/plain');
    if (file_exists($target)) {
        include $target;
    } else {
        echo "Page not found: $page";
    }
}

/**
 * --- Unrestricted File Upload ---
 * POST /?ctf_action=upload  (multipart field name: file)
 * No extension/mime whitelist, uploaded file stored in a web-accessible,
 * executable directory.
 */
function ctf_vuln_upload() {
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file'])) {
        echo json_encode(['error' => 'POST a multipart field named "file"']);
        return;
    }

    $upload_dir = ABSPATH . 'wp-content/uploads-unrestricted/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $filename = basename($_FILES['file']['name']); // no extension check at all
    $dest = $upload_dir . $filename;

    if (move_uploaded_file($_FILES['file']['tmp_name'], $dest)) {
        echo json_encode([
            'status' => 'uploaded',
            'url' => site_url('/wp-content/uploads-unrestricted/' . $filename),
        ]);
    } else {
        echo json_encode(['error' => 'upload failed']);
    }
}

/**
 * --- OS Command Injection ---
 * /?ctf_action=ping&host=<value>
 * A "network diagnostics" tool that shells out with unsanitized input.
 * No escapeshellarg(), no allow-list.
 */
function ctf_vuln_command_injection() {
    $host = $_GET['host'] ?? '127.0.0.1';

    header('Content-Type: text/plain');
    $output = shell_exec("ping -c 1 $host 2>&1");
    echo $output;
}

/**
 * --- Open Redirect ---
 * /?ctf_action=redirect&url=<value>
 * Redirects to whatever URL is supplied, no allow-list of destinations.
 * Classic phishing / OAuth-token-leak primitive.
 */
function ctf_vuln_open_redirect() {
    $url = $_GET['url'] ?? home_url();

    $target_host = parse_url($url, PHP_URL_HOST);
    $site_host = parse_url(home_url(), PHP_URL_HOST);
    if ($target_host && $target_host !== $site_host) {
        header('X-Hobocon-Flag: HOBOCON{tru5t_no_url}');
    }

    wp_redirect($url); // deliberately not validated against an allow-list
    exit;
}

/**
 * --- Insecure Direct Object Reference (IDOR) ---
 * /?ctf_action=profile&user_id=<value>
 * Returns any user's profile data by ID with no ownership/capability check --
 * works for any visitor, logged in or not.
 */
function ctf_vuln_idor() {
    $user_id = intval($_GET['user_id'] ?? 1);
    $user = get_userdata($user_id);

    header('Content-Type: application/json');
    if (!$user) {
        echo json_encode(['error' => 'no such user']);
        return;
    }

    echo json_encode([
        'ID' => $user->ID,
        'user_login' => $user->user_login,
        'user_email' => $user->user_email, // PII exposed to anyone who asks
        'roles' => $user->roles,
        'flag' => 'HOBOCON{1d0r_1s_n3v3r_0k}',
    ]);
}

/**
 * --- Broken Access Control (privilege escalation) ---
 * /?ctf_action=promote&user_id=<value>
 * Grants the administrator role to any user ID. Only checks that *someone*
 * is logged in -- never checks that the caller is themselves an admin.
 * TODO(author): this is a strong endpoint for a "become admin" flag.
 */
function ctf_vuln_broken_access_control() {
    header('Content-Type: application/json');

    if (!is_user_logged_in()) {
        echo json_encode(['error' => 'must be logged in']);
        return;
    }

    $user_id = intval($_GET['user_id'] ?? get_current_user_id());
    $user = get_userdata($user_id);
    if (!$user) {
        echo json_encode(['error' => 'no such user']);
        return;
    }

    $user->set_role('administrator'); // no current_user_can() check at all

    echo json_encode(['status' => 'promoted', 'user_id' => $user_id, 'flag' => 'HOBOCON{1_pr0m0t3d_mys3lf}']);
}

/**
 * --- CSRF (Cross-Site Request Forgery) ---
 * POST /?ctf_action=update_email  (field: email)
 * Changes the *currently logged-in* user's email with no nonce/referer check.
 * Intended demo: host an auto-submitting form on another origin and get an
 * authenticated admin to visit it while logged in.
 */
function ctf_vuln_csrf() {
    header('Content-Type: application/json');

    if (!is_user_logged_in()) {
        echo json_encode(['error' => 'must be logged in']);
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['email'])) {
        echo json_encode(['error' => 'POST an "email" field']);
        return;
    }

    // No wp_verify_nonce() / check_admin_referer() call -- any site can
    // trigger this for a logged-in visitor.
    wp_update_user([
        'ID' => get_current_user_id(),
        'user_email' => sanitize_email($_POST['email']),
    ]);

    echo json_encode(['status' => 'email updated', 'flag' => 'HOBOCON{n0_n0nc3_n0_pr0bl3m}']);
}

/**
 * --- Insecure Security Questions (broken account recovery) ---
 * /?ctf_action=reset_password
 * A "forgot password" flow gated behind three security questions whose
 * answers are sitting in plain sight on this very site's blog posts. No
 * rate limiting, no email verification step, no CAPTCHA -- just three
 * guessable answers standing between anyone and a full password reset.
 *
 * The account this is meant to protect (hobo_admin) is intentionally never
 * advertised anywhere -- finding the *username* is its own small step
 * (hint: something else on this box happily leaks arbitrary usernames by ID).
 */
function ctf_vuln_insecure_security_questions() {
    header('Content-Type: text/html');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = sanitize_user($_POST['username'] ?? '');
        $new_password = $_POST['new_password'] ?? '';

        $q1 = strtolower(trim($_POST['q1'] ?? ''));
        $q2 = strtolower(preg_replace('/[^a-z]/', '', strtolower(trim($_POST['q2'] ?? ''))));
        $q3 = strtolower(trim($_POST['q3'] ?? ''));

        // Answers are stored as hashes, not plaintext, so reading this file
        // directly (e.g. via a file-read bug elsewhere on the box) doesn't
        // hand over the answers for free -- you still have to actually solve
        // the puzzles on the site.
        $q1_ok = hash_equals('ab39c54239118a4b086b878b7878100f769dd197', sha1($q1));
        $q2_ok = hash_equals('7ee606de942092639585b668f3c6d4f43308d6df', sha1($q2));
        $q3_ok = hash_equals('a9327e3c5e1ba239d49c2d5d165ba0c94b6173f9', sha1($q3));

        $user = get_user_by('login', $username);

        if ($user && $q1_ok && $q2_ok && $q3_ok && strlen($new_password) > 0) {
            wp_set_password($new_password, $user->ID);
            echo "<p>Password reset for <strong>{$username}</strong>. You can log in now.</p>";
            echo "<p>HOBOCON{s3cur1ty_qu3st10ns_ar3_a_myth}</p>";
            return;
        }

        echo "<p>Incorrect answer(s), or no such user. Try again.</p>";
    }
    ?>
    <html><body>
        <h2>Account Recovery</h2>
        <p>Forgot your password? Answer your security questions below. (No rate limiting, no email step -- just vibes.)</p>
        <form method="post">
            <p><label>Username: <input type="text" name="username"></label></p>
            <p><label>Q1 -- SecKC got featured on Fox4 Kansas City. What year?<br>
                <input type="text" name="q1"></label></p>
            <p><label>Q2 -- If you or your bird gets harmed, you come here. What's it called?<br>
                <input type="text" name="q2"></label></p>
            <p><label>Q3 -- What was ShmooCon's logo?<br>
                <input type="text" name="q3"></label></p>
            <p><label>New password: <input type="password" name="new_password"></label></p>
            <button type="submit">Reset Password</button>
        </form>
    </body></html>
    <?php
}
