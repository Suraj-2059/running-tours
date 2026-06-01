<?php
/**
 * Admin homepage entry point.
 * Sends guests to login and signed-in admins to dashboard.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

admin_start_session();
if (is_admin_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

header('Location: login.php');
exit;
