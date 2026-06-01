<?php
/**
 * Application bootstrap — loads config, DB, and helper functions.
 * Safe version (prevents silent failures)
 */

$basePath = __DIR__;

/*
|--------------------------------------------------------------------------
| Load core files (with safety checks)
|--------------------------------------------------------------------------
*/

$configFile   = $basePath . '/config/config.php';
$dbFile       = $basePath . '/databases/database.php';
$functionsFile = $basePath . '/functions.php';

if (!file_exists($configFile)) {
    die('Missing config/config.php');
}
if (!file_exists($dbFile)) {
    die('Missing databases/database.php');
}
if (!file_exists($functionsFile)) {
    die('Missing functions.php');
}

require_once $configFile;
require_once $dbFile;
require_once $functionsFile;

/*
|--------------------------------------------------------------------------
| Start admin session safely
|--------------------------------------------------------------------------
*/
if (function_exists('admin_start_session')) {
    admin_start_session();
}

/*
|--------------------------------------------------------------------------
| Optional: prevent caching issues during development
|--------------------------------------------------------------------------
*/
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}