<?php
// Centralized Business Enquiry, Demo Request & Custom Quotation Handler
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/mail_service.php';
fx_ensure_enquiry_table($con);

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (($_POST['response_mode'] ?? '') === 'json');

function fx_respond(bool $ok, string $msg, array $extra = [], bool $isAjax = false, string $redirect = 'foundryx.php#demo'): void {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($ok ? 200 : 400);
        echo json_encode(array_merge(['ok' => $ok, 'message' => $msg], $extra));
        exit;
    }
    set_flash($ok ? 'success' : 'error', $ok ? 'Request Received' : 'Submission Error', $msg);
    header('Location: ' . $redirect);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: foundryx.php#demo');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    fx_respond(false, 'Security check failed. Please refresh the page and try again.', [], $isAjax);
}

// Honeypot spam prevention
if (!empty($_POST['website_url'])) {
    fx_respond(true, 'Thank you. Your enquiry has been received.', [], $isAjax);
}

// Simple session rate limit (max 5 submissions per 10 mins)
$now = time();
$_SESSION['_fx_enq_ts'] = array_values(array_filter($_SESSION['_fx_enq_ts'] ?? [], fn($t) => ($now - $t) < 600));
if (count($_SESSION['_fx_enq_ts']) >= 5) {
    fx_respond(false, 'Too many submissions. Please wait a few minutes or call +91 7676299021.', [], $isAjax);
}

$hospital = trim($_POST['hospital_name'] ?? '');
$person   = trim($_POST['contact_person'] ?? '');
$email    = strtolower(trim($_POST['email'] ?? ''));
$phone    = trim($_POST['phone'] ?? '');
$city     = trim($_POST['city'] ?? '');
$state    = trim($_POST['state'] ?? '');
$docs     = ($_POST['doctor_count'] ?? '') !== '' ? (int)$_POST['doctor_count'] : null;
$beds     = ($_POST['bed_count'] ?? '') !== '' ? (int)$_POST['bed_count'] : null;
$branches = ($_POST['branch_count'] ?? '') !== '' ? max(1, (int)$_POST['branch_count']) : 1;
$type     = trim($_POST['enquiry_type'] ?? 'Book a Free Demo');
$plan     = trim($_POST['interested_plan'] ?? 'Growth');
$demoDate = trim($_POST['preferred_demo_date'] ?? '') ?: null;
$demoTime = trim($_POST['preferred_demo_time'] ?? '') ?: null;
$notes    = trim($_POST['notes'] ?? '');
$source   = trim($_POST['source_page'] ?? 'foundryx.php');
$consent  = !empty($_POST['consent']);

$allowedTypes = ['Book a Free Demo', 'Custom Quotation', 'Enterprise Enquiry', 'Request a Callback', 'General Enquiry'];
if (!in_array($type, $allowedTypes, true)) $type = 'Book a Free Demo';

if ($hospital === '' || $person === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fx_respond(false, 'Please enter Hospital Name, Contact Person, and a valid Email Address.', [], $isAjax);
}
if (strlen(preg_replace('/\D+/', '', $phone)) < 10) {
    fx_respond(false, 'Please enter a valid 10-digit Phone Number.', [], $isAjax);
}
if (!$consent) {
    fx_respond(false, 'Please confirm consent so foundryX can contact you regarding your enquiry.', [], $isAjax);
}

// 1. Save enquiry FIRST in MySQL
$st = $con->prepare('INSERT INTO business_enquiries (hospital_name, contact_person, email, phone, city, state, doctor_count, bed_count, branch_count, enquiry_type, interested_plan, preferred_demo_date, preferred_demo_time, notes, source_page, consent_timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
$st->bind_param('ssssssiiissssss', $hospital, $person, $email, $phone, $city, $state, $docs, $beds, $branches, $type, $plan, $demoDate, $demoTime, $notes, $source);
if (!$st->execute()) {
    $st->close();
    fx_respond(false, 'Unable to save your enquiry right now. Please try again.', [], $isAjax);
}
$id = (int)$st->insert_id;
$st->close();

$ref = 'FX-ENQ-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
$u = $con->prepare('UPDATE business_enquiries SET enquiry_reference = ? WHERE id = ?');
$u->bind_param('si', $ref, $id); $u->execute(); $u->close();

$_SESSION['_fx_enq_ts'][] = $now;

$enq = [
    'id' => $id,
    'enquiry_reference' => $ref,
    'hospital_name' => $hospital,
    'contact_person' => $person,
    'email' => $email,
    'phone' => $phone,
    'city' => $city,
    'state' => $state,
    'doctor_count' => $docs,
    'bed_count' => $beds,
    'branch_count' => $branches,
    'enquiry_type' => $type,
    'interested_plan' => $plan,
    'preferred_demo_date' => $demoDate,
    'preferred_demo_time' => $demoTime,
    'notes' => $notes,
];

// 2. Attempt authenticated Gmail SMTP delivery (owner + customer acknowledgement)
$receiver = fx_env('ENQUIRY_RECEIVER', 'foundryx27@gmail.com');
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/hms/enquiry-submit.php'), '/\\');
$dashUrl = $scheme . '://' . $host . $base . '/owner-dashboard.php?view=enquiries';

$ownerRes = fx_smtp_send($receiver, "New {$type} | foundryX | {$hospital}", fx_owner_email_html($enq, $dashUrl), $email);
$custRes = fx_smtp_send($email, 'Thank You for Contacting foundryX', fx_customer_email_html($enq), $receiver);

$eu = $con->prepare('UPDATE business_enquiries SET owner_email_status = ?, customer_email_status = ? WHERE id = ?');
$eu->bind_param('ssi', $ownerRes['status'], $custRes['status'], $id);
$eu->execute();
$eu->close();

fx_respond(true, "Thank you! Your request has been received. Reference ID: {$ref}", [
    'reference' => $ref,
    'owner_email_status' => $ownerRes['status'],
    'customer_email_status' => $custRes['status'],
], $isAjax);
