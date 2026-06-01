<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('users');

$page_title = 'Users & Roles';
$page_sub   = 'Manage admin users and permissions';
$active_nav = 'users';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>Users & Roles Management</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
