<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('calendar');

$page_title = 'Calendar';
$page_sub   = 'Tour scheduling and availability';
$active_nav = 'calendar';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>Tour Calendar</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
