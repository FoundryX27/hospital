<?php
// Safe operational health & DB connectivity endpoint (exposes ZERO credentials or private details)
require_once __DIR__ . '/include/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$dbOk = false;
$res = @$con->query('SELECT 1');
if ($res) $dbOk = true;

http_response_code($dbOk ? 200 : 503);
echo json_encode([
    'ok' => $dbOk,
    'service' => 'foundryX Hospital Management System',
    'database' => $dbOk ? 'connected' : 'unavailable',
    'php_version' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
    'timestamp' => date('c'),
]);
