<?php
require_once dirname(__DIR__, 2) . '/include/bootstrap.php';
require_once dirname(__DIR__, 2) . '/include/saas_core.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$role = current_role();
if (!$role) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Authentication required.']);
    exit;
}

$hid = current_hospital_id();
$uid = (string)($_SESSION['pid'] ?? $_SESSION['did'] ?? $_SESSION['owner_id'] ?? $_SESSION['username'] ?? '');
$st = $con->prepare('SELECT id, title, body, target_url, is_read, created_at FROM notifications WHERE hospital_id = ? AND role = ? AND user_id = ? ORDER BY id DESC LIMIT 30');
$st->bind_param('iss', $hid, $role, $uid);
$st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$st->close();
echo json_encode(['ok' => true, 'notifications' => $rows]);
