<?php
require_once __DIR__ . '/../config.php';
mysqli_report(MYSQLI_REPORT_OFF);

$ports = [];
if (defined('DB_PORT') && DB_PORT > 0) $ports[] = (int)DB_PORT;
foreach ([3306,3307,3308] as $p) if (!in_array($p,$ports,true)) $ports[]=$p;
$conn = null;
$lastError = '';
foreach ($ports as $port) {
    $candidate = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, $port);
    if (!$candidate->connect_errno) {
        $conn = $candidate;
        break;
    }
    $lastError = $candidate->connect_error;
}
if (!$conn) {
    http_response_code(503);
    $safe=htmlspecialchars($lastError ?: 'Unable to connect to MySQL.',ENT_QUOTES,'UTF-8');
    die('<!doctype html><html><head><meta charset="utf-8"><title>EventSphere Database</title><style>body{font-family:Arial,sans-serif;background:#f6f8fb;padding:50px}.card{max-width:720px;margin:auto;background:#fff;padding:30px;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,.08)}code{background:#f1f5f9;padding:3px 6px;border-radius:4px}</style></head><body><div class="card"><h2>EventSphere database is unavailable</h2><p>Start MySQL/MariaDB in XAMPP, WAMP or Laragon, then refresh this page.</p><p><strong>Host:</strong> '.htmlspecialchars(DB_HOST).' &nbsp; <strong>Database:</strong> '.htmlspecialchars(DB_NAME).'</p><p><strong>Last connection error:</strong> '.$safe.'</p><p>Supported ports: <code>3306</code>, <code>3307</code>, <code>3308</code>. Set <code>EVENTSPHERE_DB_PORT</code> if your server uses another port.</p></div></body></html>');
}
/** @var mysqli $conn */
$conn->set_charset('utf8mb4');
