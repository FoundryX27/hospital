<?php
require_once dirname(__DIR__, 2) . '/include/bootstrap.php';
require_once dirname(__DIR__, 2) . '/include/mail_service.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!in_array(current_role(), ['admin', 'owner'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Admin or Owner access required.']);
    exit;
}

$root = dirname(__DIR__, 2);
$apps = ['admin', 'doctor', 'patient'];
$manifests = [];
foreach ($apps as $a) {
    $mp = "$root/$a/manifest.webmanifest";
    $sw = "$root/$a/sw.js";
    $manifests[$a] = [
        'manifest_exists' => is_file($mp),
        'manifest_valid' => is_file($mp) && json_decode(file_get_contents($mp), true) !== null,
        'sw_exists' => is_file($sw),
        'icons_ready' => is_file("$root/assets/pwa/icons/$a/icon-192.png") && is_file("$root/assets/pwa/icons/$a/maskable-512.png"),
    ];
}

echo json_encode([
    'ok' => true,
    'https' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'firebase_configured' => (fx_env('FIREBASE_PROJECT_ID') !== '' && fx_env('FIREBASE_VAPID_PUBLIC_KEY') !== ''),
    'vapid_configured' => (fx_env('FIREBASE_VAPID_PUBLIC_KEY') !== ''),
    'apps' => $manifests,
    'cache_version' => 'v1.0.0',
]);
