<?php
require_once dirname(__DIR__, 2) . '/include/bootstrap.php';
require_once dirname(__DIR__, 2) . '/include/saas_core.php';
require_once dirname(__DIR__, 2) . '/include/razorpay_service.php';
hms_ensure_saas($con);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Security check failed.']);
    exit;
}

$orderId = trim($_POST['razorpay_order_id'] ?? '');
$paymentId = trim($_POST['razorpay_payment_id'] ?? '');
$signature = trim($_POST['razorpay_signature'] ?? '');

if (!rzp_verify_signature($orderId, $paymentId, $signature)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Payment signature verification failed. Subscription was NOT activated.']);
    exit;
}

// Look up the pending subscription strictly by verified order_id
$st = $con->prepare('SELECT * FROM hospital_subscriptions WHERE razorpay_order_id = ? LIMIT 1');
$st->bind_param('s', $orderId);
$st->execute();
$sub = $st->get_result()->fetch_assoc();
$st->close();

if (!$sub) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Subscription order not found.']);
    exit;
}

// Idempotent duplicate protection
if ($sub['status'] === 'active') {
    echo json_encode(['ok' => true, 'message' => 'Subscription already activated.', 'redirect' => 'index1.php?tab=admin']);
    exit;
}

$subId = (int)$sub['id'];
$hospId = (int)$sub['hospital_id'];
$interval = $sub['billing_cycle'] === 'annual' ? '1 YEAR' : '1 MONTH';

$con->begin_transaction();
try {
    $u1 = $con->prepare("UPDATE hospital_subscriptions SET status = 'active', razorpay_payment_id = ?, starts_at = CURDATE(), ends_at = DATE_ADD(CURDATE(), INTERVAL $interval) WHERE id = ?");
    $u1->bind_param('si', $paymentId, $subId);
    $u1->execute();
    $u1->close();

    $u2 = $con->prepare("UPDATE hospitals SET status = 'Active' WHERE id = ?");
    $u2->bind_param('i', $hospId);
    $u2->execute();
    $u2->close();

    $u3 = $con->prepare("UPDATE maintenance_subscriptions SET status = 'active', payment_ref = ?, starts_at = CURDATE(), ends_at = DATE_ADD(CURDATE(), INTERVAL 1 YEAR) WHERE subscription_id = ?");
    $u3->bind_param('si', $paymentId, $subId);
    $u3->execute();
    $u3->close();

    $con->commit();
    hms_log_tenant_audit($con, $hospId, 'razorpay', $paymentId, 'PAYMENT_VERIFIED', "Order {$orderId} verified; hospital activated.");

    echo json_encode([
        'ok' => true,
        'message' => 'Payment verified! Your hospital account is now active.',
        'payment_id' => $paymentId,
        'redirect' => 'index1.php?tab=admin',
    ]);
} catch (Throwable $e) {
    $con->rollback();
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database activation error.']);
}
