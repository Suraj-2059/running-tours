<?php
/**
 * RunningTours Nepal — Authentication & Authorization Middleware
 * --------------------------------------------------
 * Include this at the TOP of every protected admin page:
 *
 *   require_once __DIR__ . '/includes/auth.php';
 *
 * It will:
 *  1. Start or resume a secure PHP session
 *  2. Verify the admin is logged in
 *  3. Enforce session idle timeout
 *  4. Regenerate the session ID periodically (session fixation protection)
 *  5. Validate that the session IP & user-agent match (hijack detection)
 *  6. Redirect unauthenticated users to the login page
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/databases/database.php';

// ─── 1. Configure & Start Session ─────────────────────────────────────────────

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);

    session_set_cookie_params([
        'lifetime' => 0,                     // Cookie dies when browser closes
        'path'     => SESSION_PATH,
        'domain'   => '',
        'secure'   => SESSION_SECURE,        // HTTPS-only in production
        'httponly' => true,                  // JS cannot read this cookie
        'samesite' => 'Strict',              // CSRF mitigation
    ]);

    session_start();
}

// ─── 2. Check Login Status ────────────────────────────────────────────────────

if (empty($_SESSION['admin']['id'])) {
    // Store intended URL so we can redirect after login
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? APP_URL;
    redirect(APP_URL . '/login.php');
}

// ─── 3. Idle Timeout ──────────────────────────────────────────────────────────

$last_active = $_SESSION['admin']['last_active'] ?? 0;

if ((time() - $last_active) > SESSION_LIFETIME) {
    // Graceful idle-timeout logout
    session_unset();
    session_destroy();

    // Start a fresh session to carry the flash message
    session_name(SESSION_NAME);
    session_start();
    flash('Your session expired due to inactivity. Please log in again.', 'warning');
    redirect(APP_URL . '/login.php');
}

$_SESSION['admin']['last_active'] = time();

// ─── 4. Session Fixation Protection (ID Regeneration) ────────────────────────
// Regenerate ID every 15 minutes to limit the window for fixation attacks.

$regen_after = 900; // seconds
if ((time() - ($_SESSION['admin']['id_regenerated_at'] ?? 0)) > $regen_after) {
    session_regenerate_id(true);
    $_SESSION['admin']['id_regenerated_at'] = time();
}

// ─── 5. Session Hijack Detection ─────────────────────────────────────────────
// Compare stored IP + user-agent fingerprint to current request.
// In environments with load balancers or dynamic IPs, you may want to
// relax the IP check — just remove the IP comparison below.

$fingerprint = md5(
    ($_SERVER['HTTP_USER_AGENT'] ?? '') .
    ($_SERVER['REMOTE_ADDR']     ?? '')
);

if (empty($_SESSION['admin']['fingerprint'])) {
    $_SESSION['admin']['fingerprint'] = $fingerprint;
} elseif (!hash_equals($_SESSION['admin']['fingerprint'], $fingerprint)) {
    log_app_error(
        'Possible session hijack detected for admin ID ' . ($_SESSION['admin']['id'] ?? 'unknown') .
        '. Expected: ' . $_SESSION['admin']['fingerprint'] . ' | Got: ' . $fingerprint,
        'WARNING'
    );
    session_unset();
    session_destroy();
    session_name(SESSION_NAME);
    session_start();
    flash('Security warning: your session was invalidated. Please log in again.', 'danger');
    redirect(APP_URL . '/login.php');
}

// ─── 6. Verify Admin Still Exists and Is Active in DB ────────────────────────
// Check every 5 minutes to catch deactivated accounts without forcing
// a DB query on every single page load.

$db_check_interval = 300;
if ((time() - ($_SESSION['admin']['db_checked_at'] ?? 0)) > $db_check_interval) {
    $admin = db_fetch(
        'SELECT id, name, email, role, status FROM admin_users WHERE id = ? LIMIT 1',
        [$_SESSION['admin']['id']]
    );

    if (!$admin || $admin['status'] !== 'active') {
        session_unset();
        session_destroy();
        session_name(SESSION_NAME);
        session_start();
        flash('Your account has been deactivated. Please contact the Super Admin.', 'danger');
        redirect(APP_URL . '/login.php');
    }

    // Refresh session data with latest DB values (role may have changed)
    $_SESSION['admin']['name']          = $admin['name'];
    $_SESSION['admin']['email']         = $admin['email'];
    $_SESSION['admin']['role']          = (int) $admin['role'];
    $_SESSION['admin']['db_checked_at'] = time();
}

// ─── Convenience accessor ─────────────────────────────────────────────────────

/**
 * Return the currently logged-in admin's session data.
 * Usage: $admin = current_admin();
 *        echo $admin['name'];
 */
function current_admin(): array
{
    return $_SESSION['admin'] ?? [];
}
