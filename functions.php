<?php
/**
 * RunningTours Nepal — Core Helper Functions
 * --------------------------------------------------
 * Loaded on every request via bootstrap.php.
 * Keep this file free of side effects.
 */

declare(strict_types=1);

if (!function_exists('redirect')) {

// ─── Redirection ──────────────────────────────────────────────────────────────

/**
 * Redirect to a URL and halt execution.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Redirect to a named page relative to APP_URL.
 */
function redirect_to(string $page): never
{
    redirect(APP_URL . '/' . ltrim($page, '/'));
}

function db(): PDO
{
    return Database::connect();
}

function db_fetch(string $sql, array $params = []): array|false
{
    $stmt = Database::connect()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
}

function db_execute(string $sql, array $params = []): int
{
    $stmt = Database::connect()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

function current_admin(): array
{
    return $_SESSION['admin'] ?? [];
}

// ─── Output Sanitization ──────────────────────────────────────────────────────

/**
 * Escape a string for safe HTML output.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Sanitize a string for database input (strip tags, trim).
 * Defined in config/config.php when that file is loaded first.
 */
if (!function_exists('sanitize')) {
    function sanitize(string $input): string
    {
        return trim(strip_tags($input));
    }
}

/**
 * Validate and sanitize an email address.
 */
function sanitize_email(string $email): string|false
{
    return filter_var(trim($email), FILTER_VALIDATE_EMAIL) ? strtolower(trim($email)) : false;
}

// ─── Flash Messages ───────────────────────────────────────────────────────────

/**
 * Store a flash message in the session.
 * Types: 'success' | 'danger' | 'warning' | 'info'
 */
function flash(string $message, string $type = 'success'): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

/**
 * Render and clear all pending flash messages.
 * Call once in header.php — messages are single-use.
 */
function render_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }

    foreach ($_SESSION['flash'] as $f) {
        $type = e($f['type']);
        $msg  = e($f['message']);
        $icons = ['success' => '✓', 'danger' => '✕', 'warning' => '⚠', 'info' => 'ℹ'];
        $icon  = $icons[$f['type']] ?? 'ℹ';
        echo <<<HTML
        <div class="flash-msg flash-{$type}" role="alert">
            <span class="flash-icon">{$icon}</span>
            <span>{$msg}</span>
            <button class="flash-close" onclick="this.parentElement.remove()">×</button>
        </div>
        HTML;
    }

    unset($_SESSION['flash']);
}

// ─── CSRF Protection ──────────────────────────────────────────────────────────

/**
 * Generate or return the current CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Render a hidden CSRF input field — include in every form.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . csrf_token() . '">';
}

/**
 * Verify a submitted CSRF token.
 *
 * Usage:
 *  - `verify_csrf()` — reads POST token, dies on failure (legacy behavior)
 *  - `verify_csrf($token)` — checks provided token, dies on failure
 *  - `verify_csrf($token, false)` — checks provided token, returns boolean (no die)
 *
 * Returns `true` when the token is valid, `false` otherwise.
 */
if (!function_exists('verify_csrf')) {
    function verify_csrf(?string $submitted = null, bool $dieOnFailure = true): bool
    {
        if ($submitted === null) {
            $submitted = $_POST[CSRF_TOKEN_NAME] ?? '';
        }

        $valid = hash_equals(csrf_token(), $submitted);

        if (!$valid) {
            if ($dieOnFailure) {
                http_response_code(403);
                die('CSRF token mismatch. Please go back and try again.');
            }
            return false;
        }

        return true;
    }
}

// ─── Request Helpers ──────────────────────────────────────────────────────────

/**
 * Return true if the current request is POST.
 */
function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Retrieve and sanitize a POST value.
 */
function post(string $key, string $default = ''): string
{
    return sanitize($_POST[$key] ?? $default);
}

/**
 * Retrieve and sanitize a GET value.
 */
function get_param(string $key, string $default = ''): string
{
    return sanitize($_GET[$key] ?? $default);
}

// ─── Logging ──────────────────────────────────────────────────────────────────

/**
 * Write a message to the application log file.
 * Levels: DEBUG | INFO | WARNING | ERROR | CRITICAL
 */
function log_app_error(string $message, string $level = 'ERROR'): void
{
    $logDir  = ROOT_PATH . '/logs';
    $logFile = $logDir . '/app_' . date('Y-m-d') . '.log';

    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }

    $entry = sprintf(
        "[%s] [%s] [IP:%s] %s\n",
        date('Y-m-d H:i:s'),
        $level,
        $_SERVER['REMOTE_ADDR'] ?? 'CLI',
        $message
    );

    @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}

/**
 * Log an admin action to the database activity log.
 */
if (!function_exists('log_activity')) {
    function log_activity(
        int    $admin_id,
        string $action,
        string $description,
        string $module
    ): void {
        try {
            db_execute(
                'INSERT INTO activity_logs (admin_id, action, description, module, ip_address, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())',
                [$admin_id, $action, $description, $module, $_SERVER['REMOTE_ADDR'] ?? '']
            );
        } catch (Exception $e) {
            log_app_error('Failed to write activity log: ' . $e->getMessage());
        }
    }
}

// ─── Rate Limiting (Login) ────────────────────────────────────────────────────

/**
 * Check if an IP/email combination is currently locked out.
 */
function is_locked_out(string $identifier): bool
{
    $key = 'lockout_' . md5($identifier);
    if (!isset($_SESSION[$key])) {
        return false;
    }
    if (time() < $_SESSION[$key]['until']) {
        return true;
    }
    unset($_SESSION[$key]);
    return false;
}

/**
 * Record a failed login attempt. Lock out after MAX_LOGIN_ATTEMPTS.
 * Returns remaining attempts (0 = just locked out).
 */
function record_failed_attempt(string $identifier): int
{
    $key = 'lockout_' . md5($identifier);
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['attempts' => 0, 'until' => 0];
    }
    $_SESSION[$key]['attempts']++;

    $remaining = MAX_LOGIN_ATTEMPTS - $_SESSION[$key]['attempts'];
    if ($remaining <= 0) {
        $_SESSION[$key]['until'] = time() + LOCKOUT_DURATION;
        return 0;
    }
    return $remaining;
}

/**
 * Clear failed login attempts after a successful login.
 */
function clear_failed_attempts(string $identifier): void
{
    unset($_SESSION['lockout_' . md5($identifier)]);
}

// ─── Misc Utilities ───────────────────────────────────────────────────────────

/**
 * Return a human-readable time difference (e.g. "3 hours ago").
 */
function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    return match(true) {
        $diff < 60     => 'Just now',
        $diff < 3600   => floor($diff / 60) . ' min ago',
        $diff < 86400  => floor($diff / 3600) . ' hrs ago',
        $diff < 604800 => floor($diff / 86400) . ' days ago',
        default        => date('d M Y', strtotime($datetime)),
    };
}

/**
 * Format a number as USD currency string.
 */
function format_currency(float $amount, string $symbol = '$'): string
{
    return $symbol . number_format($amount, 2);
}

/**
 * Return the role label for a given role ID.
 */
function role_label(int $role_id): string
{
    return ROLE_LABELS[$role_id] ?? 'Unknown';
}

/**
 * Check if the current admin has access to a module.
 */
function can_access(string $module): bool
{
    $role = $_SESSION['admin']['role'] ?? 99;
    return isset(MODULE_PERMISSIONS[$module]) && $role <= MODULE_PERMISSIONS[$module];
}

/**
 * Die with a 403 if the current admin cannot access a module.
 */
function require_permission(string $module): void
{
    if (!can_access($module)) {
        http_response_code(403);
        if (defined('ERRORS_PATH') && is_file(ERRORS_PATH . '/403.php')) {
            include ERRORS_PATH . '/403.php';
        } else {
            echo '403 Forbidden';
        }
        exit;
    }
}
}
