<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/import_engine.php';
require_role('admin');
hms_ensure_import_tables($con);

$type = $_GET['type'] ?? 'appointments';
$format = strtolower($_GET['format'] ?? 'csv') === 'xlsx' ? 'xlsx' : 'csv';
$reimport = !empty($_GET['reimport']);
$dept = trim($_GET['department'] ?? '');
$status = trim($_GET['status'] ?? '');
$fromDate = trim($_GET['from_date'] ?? '');
$toDate = trim($_GET['to_date'] ?? '');

$allowed = ['patients', 'doctors', 'appointments', 'enquiries'];
if (!in_array($type, $allowed, true)) {
    http_response_code(400);
    die('Invalid export type.');
}

$headers = [];
$rows = [];

if ($type === 'patients') {
    // NEVER export passwords or password hashes
    $headers = $reimport
        ? ['First Name', 'Last Name', 'Email Address', 'Phone Number', 'Gender', 'Date of Birth', 'Blood Group', 'Address', 'City', 'State', 'PIN Code', 'Emergency Contact Name', 'Emergency Contact Number', 'Account Status']
        : ['Patient ID', 'First Name', 'Last Name', 'Gender', 'Email', 'Phone', 'Blood Group', 'City', 'State', 'Account Status', 'Registered'];
    $sql = $reimport
        ? 'SELECT fname, lname, email, contact, gender, dob, blood_group, address, city, state, pin_code, emergency_contact_name, emergency_contact_phone, account_status FROM patreg ORDER BY pid DESC'
        : 'SELECT pid, fname, lname, gender, email, contact, blood_group, city, state, account_status, created_at FROM patreg ORDER BY pid DESC';
    $res = $con->query($sql);
    while ($r = $res->fetch_row()) $rows[] = $r;
} elseif ($type === 'doctors') {
    $headers = $reimport
        ? ['Full Name', 'Email Address', 'Phone Number', 'Gender', 'Specialization', 'Qualification', 'Experience in Years', 'Medical Registration Number', 'Consultation Fee', 'Available Days / Hours', 'Address', 'Joining Date', 'Account Status']
        : ['Doctor ID', 'Full Name', 'Email', 'Phone', 'Specialization', 'Fee (INR)', 'Qualification', 'Experience (Yrs)', 'Availability', 'Status'];
    $where = [];
    $params = []; $types = '';
    if ($dept !== '') { $where[] = 'spec = ?'; $params[] = $dept; $types .= 's'; }
    if ($status !== '') { $where[] = 'account_status = ?'; $params[] = $status; $types .= 's'; }
    $cols = $reimport
        ? 'username, email, phone, gender, spec, qualifications, experience_years, med_reg_no, docFees, availability, address, joining_date, account_status'
        : 'id, username, email, phone, spec, docFees, qualifications, experience_years, availability, account_status';
    $sql = "SELECT $cols FROM doctb" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC';
    $st = $con->prepare($sql);
    if ($params) $st->bind_param($types, ...$params);
    $st->execute();
    $res = $st->get_result();
    while ($r = $res->fetch_row()) $rows[] = $r;
    $st->close();
} elseif ($type === 'appointments') {
    $headers = ['Appointment ID', 'Receipt No', 'Patient ID', 'First Name', 'Last Name', 'Email', 'Contact', 'Doctor', 'Department', 'Fee (INR)', 'Date', 'Time', 'Status', 'Payment Status', 'Payment Method'];
    $where = []; $params = []; $types = '';
    if ($dept !== '') { $where[] = 'department = ?'; $params[] = $dept; $types .= 's'; }
    if ($status !== '') { $where[] = 'approval_status = ?'; $params[] = $status; $types .= 's'; }
    if ($fromDate !== '') { $where[] = 'appdate >= ?'; $params[] = $fromDate; $types .= 's'; }
    if ($toDate !== '') { $where[] = 'appdate <= ?'; $params[] = $toDate; $types .= 's'; }
    $sql = 'SELECT ID, receipt_no, pid, fname, lname, email, contact, doctor, department, docFees, appdate, apptime, approval_status, payment_status, payment_method FROM appointmenttb'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ID DESC';
    $st = $con->prepare($sql);
    if ($params) $st->bind_param($types, ...$params);
    $st->execute();
    $res = $st->get_result();
    while ($r = $res->fetch_row()) $rows[] = $r;
    $st->close();
} elseif ($type === 'enquiries') {
    $headers = ['ID', 'Name', 'Email', 'Contact', 'Message', 'Submitted'];
    $res = $con->query('SELECT id, name, email, contact, message, created_at FROM contact ORDER BY id DESC');
    while ($r = $res->fetch_row()) $rows[] = $r;
}

// Log export in audit table
$actor = $_SESSION['username'] ?? 'admin';
$cnt = count($rows);
$fJson = json_encode(['department' => $dept, 'status' => $status, 'from_date' => $fromDate, 'to_date' => $toDate, 'reimport' => $reimport]);
$lg = $con->prepare('INSERT INTO export_logs (module, format, exported_by, record_count, filters_json) VALUES (?, ?, ?, ?, ?)');
$lg->bind_param('sssis', $type, $format, $actor, $cnt, $fJson);
$lg->execute();
$lg->close();

$filename = 'GlobalHospitals-' . ucfirst($type) . '-' . date('Y-m-d') . '.' . $format;
if ($format === 'xlsx') {
    hms_output_xlsx($filename, ucfirst($type), $headers, $rows, [], $reimport);
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, $headers);
foreach ($rows as $row) {
    fputcsv($out, array_map('hms_csv_safe', $row));
}
fclose($out);
exit;
