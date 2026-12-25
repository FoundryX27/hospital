<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/import_engine.php';
require_role('admin');
hms_ensure_import_tables($con);

$type = $_GET['type'] ?? '';

// 1. Download Error Report CSV for an import job
if ($type === 'errors') {
    $jobId = (int)($_GET['job_id'] ?? 0);
    if ($jobId <= 0) { http_response_code(400); die('Invalid job ID.'); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="GlobalHospitals-Import-Errors-Job-' . $jobId . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Row Number', 'Field', 'Error Message', 'Raw Row Data']);
    $st = $con->prepare('SELECT row_num, field_name, error_message, raw_data_json FROM import_errors WHERE job_id = ? ORDER BY row_num ASC');
    $st->bind_param('i', $jobId);
    $st->execute();
    $res = $st->get_result();
    while ($r = $res->fetch_assoc()) {
        fputcsv($out, [
            $r['row_num'],
            hms_csv_safe($r['field_name']),
            hms_csv_safe($r['error_message']),
            hms_csv_safe($r['raw_data_json']),
        ]);
    }
    $st->close();
    fclose($out);
    exit;
}

// 2. Download Blank or Sample Import Template (XLSX or CSV)
$modules = hms_import_modules();
$module = $_GET['module'] ?? 'doctors';
if (!isset($modules[$module])) {
    http_response_code(400);
    die('Invalid template module.');
}

$format = strtolower($_GET['format'] ?? 'xlsx') === 'csv' ? 'csv' : 'xlsx';
$mode = ($_GET['mode'] ?? 'sample') === 'blank' ? 'blank' : 'sample';

$mod = $modules[$module];
$headers = [];
$instructions = [
    ['Module', $mod['label']],
    ['Required Format', 'Upload as .xlsx or .csv (UTF-8). Keep row 1 column headers intact.'],
    ['Date Format', 'YYYY-MM-DD (e.g., 2026-12-25). Excel serial dates are also supported.'],
    ['Time Format', 'HH:MM:SS in 24-hour format (e.g., 10:00:00 or 14:30:00).'],
    ['Security Notice', 'Never include plaintext passwords. Imported accounts are created with Pending Activation status.'],
    ['Duplicate Handling', 'Duplicates are detected by email address, registration number, or appointment slot.'],
];
foreach ($mod['fields'] as $key => $f) {
    $headers[] = $f['label'];
    $instructions[] = [
        $f['label'] . ($f['required'] ? ' (REQUIRED)' : ' (Optional)'),
        'Field key: ' . $key . ($f['required'] ? ' — Must not be empty.' : ''),
    ];
}
$rows = $mode === 'sample' ? $mod['sample_rows'] : [];
$baseName = ucfirst($module) . '_Import_Template' . ($mode === 'blank' ? '_Blank' : '');

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $baseName . '.csv"');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM for Excel compatibility
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, array_map('hms_csv_safe', $row));
    }
    fclose($out);
    exit;
}

hms_output_xlsx($baseName . '.xlsx', $mod['label'], $headers, $rows, $instructions, false);
