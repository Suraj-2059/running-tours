<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('packages');

$page_title = 'Packages';
$page_sub   = 'Manage tour packages';
$active_nav = 'packages';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>Tour Packages</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
