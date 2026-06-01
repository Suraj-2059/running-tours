<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('emails');

$page_title = 'Email System';
$page_sub   = 'Send and manage email communications';
$active_nav = 'emails';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>Email System</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
