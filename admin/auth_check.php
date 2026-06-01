<?php
// admin/includes/auth_check.php
// Include at the TOP of every admin page (before any output)

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../databases/database.php';

require_admin_login();

// Refresh admin data on every page
$_pdo       = Database::connect();
$_adminStmt = $_pdo->prepare("SELECT id, name, email, role, status FROM admin_users WHERE id=? AND status='active' LIMIT 1");
$_adminStmt->execute([$_SESSION['admin']['id']]);
$current_admin = $_adminStmt->fetch();

if (!$current_admin) {
    session_destroy();
    header('Location: ' . ADMIN_URL . '/login.php?expired=1');
    exit;
}
