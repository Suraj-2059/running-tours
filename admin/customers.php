<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('customers');

$page_title = 'Customers';
$page_sub   = 'Manage customer database';
$active_nav = 'customers';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>Customers</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
