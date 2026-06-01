<?php
// One-time helper: create Super Admin user (run then delete)
require_once __DIR__ . '/config/config.php';
require_once dirname(__DIR__) . '/databases/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$email = 'admin@runningtoursnepal.com';
$password = 'Admin@2026';
$name = 'Super Admin';
try {
    $exists = db_fetch('SELECT id FROM admin_users WHERE email = ? LIMIT 1', [$email]);
    if ($exists) {
        echo "Admin account already exists: {$email} (id: " . htmlspecialchars($exists['id']) . ")";
        exit;
    }
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => defined('BCRYPT_COST') ? BCRYPT_COST : 12]);
    $sql = 'INSERT INTO admin_users (name, email, password_hash, role, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())';
    $rows = db_execute($sql, [$name, $email, $hash, 1, 'active']);
    if ($rows) {
        echo "Created Super Admin: {$email} — password: {$password}.\n";
        echo "IMPORTANT: Delete this file immediately after use (Admins/create_admin.php).";
    } else {
        echo "Failed to insert admin row. Check database permissions and table schema.";
    }
} catch (Exception $e) {
    echo 'Error: ' . htmlspecialchars($e->getMessage());
}
