<?php
declare(strict_types=1);

// ─────────────────────────────────────────────
// 1. CONFIG + FUNCTIONS (ALWAYS FIRST)
// ─────────────────────────────────────────────
require_once __DIR__ . '/config/config.php';
require_once dirname(__DIR__) . '/functions.php';

// ─────────────────────────────────────────────
// 2. DATABASE CLASSES
// ─────────────────────────────────────────────
require_once __DIR__ . '/databases/database.php';

// ─────────────────────────────────────────────
// 3. SESSION START (SAFE)
// ─────────────────────────────────────────────
if (function_exists('admin_start_session')) {
    admin_start_session();
} else {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// ─────────────────────────────────────────────
// 4. DEBUG (OPTIONAL)
// ─────────────────────────────────────────────
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Optional debug log
function debug_log($msg) {
    $dbgDir = __DIR__ . '/../logs';
    if (!is_dir($dbgDir)) {
        mkdir($dbgDir, 0755, true);
    }
    file_put_contents(
        $dbgDir . '/login_debug.txt',
        "\n--- " . date('c') . " ---\n" . print_r($msg, true),
        FILE_APPEND
    );
}

// ─────────────────────────────────────────────
// 4. DATABASE CONNECTION
// ─────────────────────────────────────────────
try {
    $pdo = Database::connect();
    if (!$pdo) {
        throw new Exception("Database connection failed");
    }
} catch (Throwable $e) {
    debug_log($e->getMessage());
    die("Database error: " . htmlspecialchars($e->getMessage()));
}

// ─────────────────────────────────────────────
// 5. IF ALREADY LOGGED IN → REDIRECT
// ─────────────────────────────────────────────
if (
    !empty($_SESSION['admin']['id']) &&
    !empty($_SESSION['admin']['fingerprint'])
) {
    header("Location: dashboard.php");
    exit;
}

// ─────────────────────────────────────────────
// 6. LOGIN PROCESS
// ─────────────────────────────────────────────
$errors = [];

if (is_post()) {

    debug_log($_POST);

    try {
        verify_csrf();
    } catch (Throwable $e) {
        $errors[] = "CSRF error: " . $e->getMessage();
    }

    $email = sanitize_email(post('email'));
    $password = post('password');

    if (!$email) {
        $errors[] = "Invalid email address";
    }

    if (strlen($password) < PASSWORD_MIN_LEN) {
        $errors[] = "Password too short";
    }

    if (empty($errors)) {

        $identifier = $email;

        if (is_locked_out($identifier)) {
            $errors[] = "Too many attempts. Try later.";
        } else {

            $admin = db_fetch(
                "SELECT id, name, email, password_hash, role, status
                 FROM admin_users
                 WHERE email = ?
                 LIMIT 1",
                [$email]
            );

            $valid =
                $admin &&
                $admin['status'] === 'active' &&
                password_verify($password, $admin['password_hash']);

            if ($valid) {

                clear_failed_attempts($identifier);

                session_regenerate_id(true);

                // ── SET SESSION (ONLY HERE) ──
                $_SESSION['admin'] = [
                    'id'        => (int)$admin['id'],
                    'name'      => $admin['name'],
                    'email'     => $admin['email'],
                    'role'      => (int)$admin['role'],
                    'logged_in' => true,
                    'fingerprint' => md5(
                        ($_SERVER['HTTP_USER_AGENT'] ?? '') .
                        ($_SERVER['REMOTE_ADDR'] ?? '')
                    ),
                    'last_active' => time()
                ];

                $_SESSION['last_activity'] = time();

                db_execute(
                    "UPDATE admin_users
                     SET last_login_at = NOW(),
                         last_login_ip = ?
                     WHERE id = ?",
                    [$_SERVER['REMOTE_ADDR'] ?? '', $admin['id']]
                );

                log_activity((int)$admin['id'], 'Login', 'Successful login', 'Auth');

                flash("Welcome " . $admin['name'], "success");

                redirect(APP_URL . "/dashboard.php");
            } else {

                $remaining = record_failed_attempt($identifier);

                $errors[] = "Invalid login details";

                if ($remaining <= 2) {
                    $errors[] = "Attempts left: " . $remaining;
                }
            }
        }
    }
}
?>

<!-- ───────────────────────────────────────────── -->
<!-- 7. HTML LOGIN FORM -->
<!-- ───────────────────────────────────────────── -->
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>

<h2>Admin Login</h2>

<?php if (!empty($errors)): ?>
    <ul style="color:red;">
        <?php foreach ($errors as $e): ?>
            <li><?= e($e) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php render_flash(); ?>

<form method="POST">
    <?= csrf_field() ?>

    <input type="email" name="email" placeholder="Email" required><br><br>

    <input type="password" name="password" placeholder="Password" required><br><br>

    <button type="submit">Login</button>
</form>

</body>
</html>