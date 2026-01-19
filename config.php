<?php
/**
 * Medi-Link Configuration File
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'medi_link');

// Security Settings
define('HASH_COST', 12);
define('SESSION_LIFETIME', 3600); // 1 hour

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Timezone
date_default_timezone_set('UTC');

// URL Configuration
define('PROJECT_FOLDER', 'medi-link');

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";

if (PROJECT_FOLDER === '') {
    define('BASE_URL', $protocol . $_SERVER['HTTP_HOST']);
} else {
    define('BASE_URL', $protocol . $_SERVER['HTTP_HOST'] . '/' . PROJECT_FOLDER);
}

// Helper Functions
function url($path = '') {
    $path = ltrim($path, '/');
    return BASE_URL . '/' . $path;
}

function redirect($path)
{
    header("Location: /medi-link/" . ltrim($path, '/'));
    exit;
}

function asset($path) {
    $path = ltrim($path, '/');
    return BASE_URL . '/assets/' . $path;
}
?>
