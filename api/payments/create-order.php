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
    echo json_encode(['ok' => false, 'error' => 'Security check failed. Please refresh the page.']);
    exit;
}

try {
    $hName = trim($_POST['hospital_name'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $adminUser = trim($_POST['admin_username'] ?? '');
    $adminPass = (string)($_POST['admin_password'] ?? '');
    $planCode = trim($_POST['plan_code'] ?? 'growth');
    $cycle = ($_POST['billing_cycle'] ?? 'monthly') === 'annual' ? 'annual' : 'monthly';
    $maintMethod = ($_POST['maint_method'] ?? 'annual_upfront') === 'monthly_recurring' ? 'monthly_recurring' : 'annual_upfront';
    $includeSetup = !empty($_POST['include_setup']);

    if ($hName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($adminUser) < 3 || strlen($adminPass) < 6) {
        throw new RuntimeException('Provide hospital name, valid email, admin username (3+ chars), and password (6+ chars).');
    }

    // Check duplicate admin username before creating Razorpay order
    $du = $con->prepare('SELECT username FROM admintb WHERE username = ? LIMIT 1');
    $du->bind_param('s', $adminUser);
    $du->execute();
    $du->store_result();
    if ($du->num_rows > 0) {
        $du->close();
        throw new RuntimeException('Admin username is already taken. Please choose another.');
    }
    $du->close();

    // Calculate authoritative total strictly on the server (integer paise)
    $calc = hms_calc_checkout($con, $planCode, $cycle, $maintMethod, [], $includeSetup);
    $plan = $calc['plan'];
    $planId = (int)$plan['id'];
    $amountPaise = (int)$calc['payable_now_paise'];
    $amountInr = round($amountPaise / 100, 2);

    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $hName), '-')) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    $code = 'HOSP-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

    // Create REAL Razorpay Order via server-side cURL
    $rzpOrder = rzp_create_order($amountPaise, $code, [
        'hospital_code' => $code,
        'plan' => $plan['code'],
        'billing_cycle' => $cycle,
    ]);
    $orderId = $rzpOrder['id'];

    $con->begin_transaction();
    $hs = $con->prepare("INSERT INTO hospitals (code, name, slug, email, phone, city, plan_id, status, onboarding_step) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending Payment', 1)");
    $hs->bind_param('ssssssi', $code, $hName, $slug, $email, $phone, $city, $planId);
    $hs->execute();
    $hospId = (int)$hs->insert_id;
    $hs->close();

    $hash = password_hash($adminPass, PASSWORD_DEFAULT);
    $as = $con->prepare('INSERT INTO admintb (username, password, hospital_id) VALUES (?, ?, ?)');
    $as->bind_param('ssi', $adminUser, $hash, $hospId);
    $as->execute();
    $as->close();

    $ss = $con->prepare("INSERT INTO hospital_subscriptions (hospital_id, plan_id, billing_cycle, amount, base_amount_paise, maintenance_amount_paise, addon_amount_paise, setup_amount_paise, total_amount_paise, maintenance_mode, status, razorpay_order_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
    $ss->bind_param('iisdiiiiiss', $hospId, $planId, $cycle, $amountInr, $calc['base_paise'], $calc['maintenance_upfront_paise'], $calc['addon_paise'], $calc['setup_paise'], $amountPaise, $calc['maintenance_mode'], $orderId);
    $ss->execute();
    $subId = (int)$ss->insert_id;
    $ss->close();

    if ($cycle === 'annual') {
        $ms = $con->prepare("INSERT INTO maintenance_subscriptions (hospital_id, subscription_id, billing_method, monthly_amount_paise, annual_amount_paise, status, next_payment_date) VALUES (?, ?, ?, ?, ?, 'pending', DATE_ADD(CURDATE(), INTERVAL 1 MONTH))");
        $ms->bind_param('iisii', $hospId, $subId, $maintMethod, $calc['maintenance_monthly_paise'], $calc['maintenance_annual_paise']);
        $ms->execute();
        $ms->close();
    }
    $con->commit();

    hms_log_tenant_audit($con, $hospId, 'system', $adminUser, 'RZP_ORDER_CREATED', "Order {$orderId} for {$code} (" . hms_paise_inr($amountPaise) . ")");

    // Never return key_secret to frontend!
    echo json_encode([
        'ok' => true,
        'key_id' => rzp_key_id(),
        'order_id' => $orderId,
        'amount' => $amountPaise,
        'currency' => 'INR',
        'hospital_code' => $code,
        'hospital_name' => $hName,
        'plan_name' => $plan['name'],
        'email' => $email,
        'phone' => $phone,
    ]);
} catch (Throwable $e) {
    if ($con->errno === 0 && isset($hospId)) { @$con->rollback(); }
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
