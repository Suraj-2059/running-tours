<?php
/**
 * RunningTours Nepal — Secure Logout
 * --------------------------------------------------
 * Properly destroys the session, clears the cookie,
 * logs the action, then redirects to the login page.
 *
 * URL: /logout.php
 * Accepts GET ?token=<csrf> or POST with _csrf_token.
 * Either is fine; POST is preferred for forms/buttons.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/../databases/database.php';
require_once __DIR__ . '/../functions.php';

// Start the session so we can read from it before destroying
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => SESSION_PATH,
        'secure'   => SESSION_SECURE,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ─── CSRF check for POST requests ─────────────────────────────────────────────
// For GET-based logout links, pass ?token=<csrf_token()>
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
} elseif (isset($_GET['token'])) {
    if (!hash_equals(csrf_token(), $_GET['token'])) {
        die('Invalid logout token.');
    }
}
// If no token at all (direct navigation), still allow logout — failing silently
// is better than trapping users in a session.

// ─── Log the logout event before destroying the session ───────────────────────
if (!empty($_SESSION['admin']['id'])) {
    try {
        log_activity(
            (int) $_SESSION['admin']['id'],
            'Logout',
            'Admin logged out',
            'Auth'
        );
    } catch (Exception) {
        // Non-fatal — always proceed with logout
    }
}

// ─── Destroy the session thoroughly ───────────────────────────────────────────

// 1. Clear all session variables
$_SESSION = [];

// 2. Delete the session cookie from the browser
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,          // Set expiry in the past
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 3. Destroy server-side session data
session_destroy();

// ─── Start a fresh session only to carry the goodbye flash ───────────────────
session_name(SESSION_NAME);
session_start();
flash('You have been logged out successfully. See you next time! 👋', 'success');

redirect(APP_URL . '/login.php');
