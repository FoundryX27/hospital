<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/pdf_receipt.php';

$role = current_role();
if (!$role) {
    http_response_code(403);
    die('Please sign in to access billing documents.');
}

$appId = (int)($_GET['ID'] ?? 0);
if ($appId <= 0) {
    http_response_code(400);
    die('Invalid appointment reference.');
}

// Strict single-appointment lookup (prevents duplicate billing entries)
$stmt = $con->prepare('SELECT * FROM appointmenttb WHERE ID = ? LIMIT 1');
$stmt->bind_param('i', $appId);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$app) {
    http_response_code(404);
    die('Appointment record not found.');
}

// Authorization check
if ($role === 'patient' && (int)$app['pid'] !== (int)($_SESSION['pid'] ?? 0)) {
    http_response_code(403);
    die('You are not authorized to access this document.');
}
if ($role === 'doctor' && strcasecmp($app['doctor'], $_SESSION['dname'] ?? '') !== 0) {
    http_response_code(403);
    die('You are not authorized to access this document.');
}

// Optional latest prescription for this specific appointment ID
$pst = $con->prepare('SELECT * FROM prestb WHERE ID = ? ORDER BY pres_id DESC LIMIT 1');
$pst->bind_param('i', $appId);
$pst->execute();
$pres = $pst->get_result()->fetch_assoc();
$pst->close();

$meta = hms_receipt_meta($app);
$issueDate = date('d M Y');
$fee = (float)$app['docFees'];
$paidAmt = $meta['is_paid'] ? $fee : 0.0;
$balance = $meta['is_paid'] ? 0.0 : ($meta['status'] === 'CANCELLED' ? 0.0 : $fee);

// Build line items (strictly from real appointment record)
$items = [
    [
        'title' => 'Outpatient Consultation',
        'subtitle' => 'Dr. ' . ($app['doctor'] ?? '—') . ' — ' . (!empty($app['department']) ? $app['department'] : 'General') . '  •  App ID #' . (int)$app['ID'],
        'qty' => 1,
        'unit_price' => $fee,
        'amount' => $fee,
    ],
];

// Signed QR Verification URL (zero PII)
$sig = hms_verify_token($meta['receipt_no'], $meta['status'], $issueDate);
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/hms/receipt.php'), '/\\');
$verifyUrl = $scheme . '://' . $host . $basePath . '/verify_receipt.php?' . http_build_query([
    'ref' => $meta['receipt_no'],
    'st' => $meta['status'],
    'dt' => $issueDate,
    'sig' => $sig,
]);

require_once __DIR__ . '/TCPDF/tcpdf.php';

$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Global Hospitals HMS');
$pdf->SetAuthor('Global Hospitals');
$pdf->SetTitle($meta['title'] . ' - ' . $meta['receipt_no']);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(15, 14, 15);
$pdf->SetAutoPageBreak(false, 12);
$pdf->AddPage();

// Layer 1: Subtle diagonal status watermark
renderStatusWatermark($pdf, $meta);

// Layer 2: Full-width premium hospital header
$y = renderHospitalHeader($pdf, $app, $meta, $issueDate);

// Layer 3: Side-by-side Patient & Appointment Info Cards
$cardW = 87.5;
$cardH = 51.0;
renderPatientInformation($pdf, $app, 15, $y, $cardW, $cardH);
renderAppointmentInformation($pdf, $app, 15 + $cardW + 5, $y, $cardW, $cardH);
$y += $cardH + 9.0;

// Layer 4: Billing Details Table
$y = renderBillingTable($pdf, $items, $y);

// Layer 5: Two-column Payment Information + Bill Summary
$y = renderPaymentSummary($pdf, $app, $meta, $fee, $paidAmt, $balance, $y);

// Layer 6: Optional Prescription Summary (only when issued for this appointment)
if ($pres) {
    $y = renderPrescriptionSummary($pdf, $pres, $y);
}

// Layer 7: QR Verification + Authorized Signatory
renderSignatureSection($pdf, $meta, $verifyUrl, $y);

// Layer 8: Hospital Footer
renderHospitalFooter($pdf, $meta);

$action = ($_GET['action'] ?? 'preview') === 'download' ? 'D' : 'I';
$pdf->Output($meta['filename'], $action);
exit;
