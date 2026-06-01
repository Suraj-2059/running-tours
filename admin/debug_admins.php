<?php
// Temporary debug page: lists admin_users
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/functions.php';
require_once dirname(__DIR__) . '/databases/database.php';

header('Content-Type: text/html; charset=utf-8');
echo '<h2>Admin Users (debug)</h2>';
try {
    $pdo  = Database::connect();
    $rows = $pdo->query('SELECT id, name, email, role, status, last_login_at FROM admin_users')->fetchAll();
    if (empty($rows)) {
        echo '<p><em>No admin users found.</em></p>';
    } else {
        echo '<table border="1" cellpadding="6" cellspacing="0">';
        echo '<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th></tr>';
        foreach ($rows as $r) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($r['id']) . '</td>';
            echo '<td>' . htmlspecialchars($r['name']) . '</td>';
            echo '<td>' . htmlspecialchars($r['email']) . '</td>';
            echo '<td>' . htmlspecialchars($r['role']) . '</td>';
            echo '<td>' . htmlspecialchars($r['status']) . '</td>';
            echo '<td>' . htmlspecialchars($r['last_login_at']) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    }
} catch (Exception $e) {
    echo '<p style="color:red;">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

echo '<p>If a Super Admin row exists, try signing in with <strong>admin@runningtoursnepal.com</strong> / <strong>Admin@2026</strong>.</p>';
echo '<p>Remove this file after debugging.</p>';
