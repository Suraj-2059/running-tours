<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('settings');

$page_title = 'Settings';
$page_sub   = 'Application configuration';
$active_nav = 'settings';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>Settings</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
