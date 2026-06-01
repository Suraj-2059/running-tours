<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('bookings');

$page_title = 'Bookings';
$page_sub   = 'Manage tour bookings';
$active_nav = 'bookings';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>Bookings Management</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
