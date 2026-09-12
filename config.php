<?php

// Robust dynamic Site URL detection
if (!defined('SITE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Auto-detect base folder
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if (stripos($scriptDir, 'eventsphere') !== false) {
        $baseFolder = substr($scriptDir, 0, stripos($scriptDir, 'eventsphere') + strlen('eventsphere'));
    } else {
        $baseFolder = '/eventsphere';
    }
    
    $baseUrl = rtrim($protocol . $host . $baseFolder, '/') . '/';
    define('SITE_URL', $baseUrl);
    define('APP_URL', rtrim($baseUrl, '/'));
}

if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'EventSphere');
}

if (!defined('DB_HOST')) {
    define('DB_HOST', '127.0.0.1');
    define('DB_NAME', 'eventsphere');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_PORT', (int)(getenv('EVENTSPHERE_DB_PORT') ?: 3306));
}

date_default_timezone_set('Asia/Kathmandu');