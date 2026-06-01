<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('marketing');

$page_title = 'Marketing';
$page_sub   = 'Campaigns and promotional tools';
$active_nav = 'marketing';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>Marketing Management</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
