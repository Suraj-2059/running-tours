<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('logs');

$page_title = 'Activity Logs';
$page_sub   = 'Audit trail and system logs';
$active_nav = 'logs';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>Activity Logs</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
