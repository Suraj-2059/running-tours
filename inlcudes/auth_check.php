<?php
// API auth guard for admin JSON endpoints
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

require_admin_login();

$pdo = Database::connect();
$stmt = $pdo->prepare("SELECT id, name, email, role, status FROM admin_users WHERE id = ? AND status = 'active' LIMIT 1");
$stmt->execute([$_SESSION['admin']['id'] ?? 0]);
$current_admin = $stmt->fetch();

if (!$current_admin) {
    session_destroy();
    $loginUrl = defined('APP_URL') ? rtrim(APP_URL, '/') . '/admin/login.php?expired=1' : '/admin/login.php?expired=1';
    header('Location: ' . $loginUrl);
    exit;
}
