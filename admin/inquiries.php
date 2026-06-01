<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('inquiries');

$page_title = 'Inquiries';
$page_sub   = 'Customer inquiries and support tickets';
$active_nav = 'inquiries';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>Customer Inquiries</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
