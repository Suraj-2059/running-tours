<?php
// Temporary test: verify stored admin hash and password verification
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/databases/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$email = 'admin@runningtoursnepal.com';
$testPassword = 'Admin@2026';
try {
    $admin = db_fetch('SELECT id, name, email, password_hash, status FROM admin_users WHERE email = ? LIMIT 1', [$email]);
    if (!$admin) {
        echo "No admin found for email: {$email}<br>";
        exit;
    }
    echo "Found admin: " . htmlspecialchars($admin['name']) . " (id: " . htmlspecialchars($admin['id']) . ")<br>";
    echo "Status: " . htmlspecialchars($admin['status']) . "<br>";
    echo "Password hash: " . htmlspecialchars(substr($admin['password_hash'],0,60)) . "...<br>";
    $ok = password_verify($testPassword, $admin['password_hash']);
    echo "password_verify('{$testPassword}', stored_hash) => ";
    echo $ok ? '<strong>TRUE</strong>' : '<strong>FALSE</strong>';
    echo "<br>\n";
    if ($ok) {
        echo "Password cost info: ";
        var_export(password_get_info($admin['password_hash']));
    }
    echo "<p>After debugging, delete this file: Admins/test_login.php</p>";
} catch (Exception $e) {
    echo 'Error: ' . htmlspecialchars($e->getMessage());
}
