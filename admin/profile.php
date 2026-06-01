<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();

$page_title = 'My Profile';
$page_sub   = 'View and edit admin profile';
$active_nav = 'dashboard';

$admin = current_admin();

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>My Profile</h1>
    
    <div style="max-width: 600px;">
        <div style="background: var(--surface); padding: 20px; border-radius: 8px; margin-bottom: 20px;">
            <p><strong>Name:</strong> <?= e($admin['name'] ?? 'Unknown') ?></p>
            <p><strong>Email:</strong> <?= e($admin['email'] ?? 'Unknown') ?></p>
            <p><strong>Role:</strong> <?= e(role_label((int)($admin['role'] ?? 3))) ?></p>
            <p><strong>Status:</strong> <span style="color: #2a9d8f;">Active</span></p>
        </div>
        <p style="color: var(--muted); font-size: 13px;">Profile editing functionality is under development.</p>
    </div>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
