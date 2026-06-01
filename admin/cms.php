<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/databases/database.php';
require_once dirname(dirname(__DIR__)) . '/functions.php';
require_admin_login();
require_permission('cms');

$page_title = 'Content Management';
$page_sub   = 'Blog posts and website content';
$active_nav = 'cms';

require __DIR__ . '/../header.php';
?>

<div class="section">
    <h1>CMS - Content Management</h1>
    <p>This module is under development.</p>
</div>

<?php require __DIR__ . '/../footer.php'; ?>
