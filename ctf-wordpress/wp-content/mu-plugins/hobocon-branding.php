<?php
/**
 * Plugin Name: Hobocon Branding
 * Description: Terminal/hacker-con visual theme for the login and admin screens
 *              (dark background, green monospace accents) plus Hobocon-flavored
 *              site strings. Purely cosmetic, no security impact.
 */

if (!defined('ABSPATH')) exit;

// --- Login screen styling ---
add_action('login_enqueue_scripts', function () {
    ?>
    <style>
        body.login {
            background: #1c1e22 !important;
            font-family: "Courier New", Courier, monospace;
        }
        body.login #login h1 a {
            background-image: none;
            width: auto;
            height: auto;
            text-indent: 0;
            font-family: "Courier New", Courier, monospace;
            color: #39ff14;
            font-size: 28px;
            font-weight: bold;
        }
        body.login #login h1 a::before {
            content: "root@hobocon:~# ";
            color: #666;
        }
        body.login form {
            background: #111 !important;
            border: 1px solid #39ff14 !important;
            box-shadow: 0 0 12px rgba(57,255,20,0.25) !important;
        }
        body.login label,
        body.login #nav a,
        body.login #backtoblog a {
            color: #39ff14 !important;
            font-family: "Courier New", Courier, monospace;
        }
        body.login input[type=text],
        body.login input[type=password] {
            background: #000 !important;
            border: 1px solid #39ff14 !important;
            color: #39ff14 !important;
            font-family: "Courier New", Courier, monospace;
        }
        body.login .button-primary {
            background: #39ff14 !important;
            border-color: #39ff14 !important;
            color: #000 !important;
            text-shadow: none !important;
            box-shadow: none !important;
            font-family: "Courier New", Courier, monospace;
            font-weight: bold;
        }
        body.login .button-primary:hover {
            background: #2ecc0f !important;
        }
        body.login #login_error,
        body.login .message {
            background: #111 !important;
            border-left: 4px solid #39ff14 !important;
            color: #39ff14 !important;
        }
    </style>
    <?php
});

add_filter('login_headerurl', function () {
    return 'https://www.hobocon.com';
});

add_filter('login_headertext', function () {
    return 'HOBOCON';
});

// --- Front-end site theme (matches login/admin: dark bg, terminal green, monospace) ---
add_action('wp_head', function () {
    ?>
    <style>
        :root {
            --hobocon-bg: #1c1e22;
            --hobocon-bg-alt: #262931;
            --hobocon-green: #39ff14;
            --hobocon-green-dim: #2ecc0f;
            --hobocon-text: #dcdcdc;
            --hobocon-pink: #ff4fd8;
        }
        html, body {
            background: var(--hobocon-bg) !important;
            color: var(--hobocon-text) !important;
            font-family: "Courier New", Courier, monospace !important;
        }
        body * {
            font-family: "Courier New", Courier, monospace !important;
        }
        a {
            color: var(--hobocon-green) !important;
        }
        a:hover {
            color: var(--hobocon-green-dim) !important;
        }
        h1, h2, h3, h4, h5, h6 {
            color: var(--hobocon-green) !important;
            text-transform: uppercase;
        }
        h1::before { content: "# "; color: #666; }
        h2::before, h3::before { content: "> "; color: #666; }
        header, footer, .site-header, .site-footer,
        .wp-block-group, .wp-block-cover, article, .entry-content,
        .site-content, #content, #main {
            background: var(--hobocon-bg-alt) !important;
            border-color: var(--hobocon-green) !important;
        }
        input, textarea, select, button,
        .wp-block-button__link, .wp-element-button {
            background: #000 !important;
            border: 1px solid var(--hobocon-green) !important;
            color: var(--hobocon-green) !important;
        }
        .wp-block-button__link:hover, .wp-element-button:hover {
            background: var(--hobocon-green) !important;
            color: #000 !important;
        }
        ::selection {
            background: var(--hobocon-green);
            color: #000;
        }
        blockquote, pre, code {
            background: var(--hobocon-bg) !important;
            border-left: 3px solid var(--hobocon-green) !important;
            color: var(--hobocon-green) !important;
        }
        code {
            display: inline-block;
            padding: 1px 7px;
            margin-left: 6px;
            border-left: none !important;
            border-radius: 3px;
            font-size: 0.85em;
        }
        .iconapop {
            color: var(--hobocon-pink) !important;
            font-weight: bold;
            display: inline-block;
            margin-left: 6px;
            font-size: 0.8em;
            letter-spacing: 0.04em;
        }
    </style>
    <?php
});


// tints links/buttons so the CTF target reads as "on brand") ---
add_action('admin_head', function () {
    ?>
    <style>
        #wpadminbar,
        #adminmenu, #adminmenuback, #adminmenuwrap {
            background: #0d0d0d !important;
        }
        a.menu-top:hover, li.wp-has-current-submenu .wp-submenu, .folded .wp-has-current-submenu .wp-submenu {
            background: #111 !important;
        }
        #adminmenu a, #adminmenu div.wp-menu-name {
            color: #39ff14 !important;
        }
    </style>
    <?php
});

// --- Site identity strings ---
add_filter('admin_email_check_interval', '__return_false');
