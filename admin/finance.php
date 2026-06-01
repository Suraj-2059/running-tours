<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('finance');

$page_title = 'Finance & Revenue';
$page_sub   = 'Revenue tracking and financial reports';
$active_nav = 'finance';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>Finance & Revenue</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
