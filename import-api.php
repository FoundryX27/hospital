<?php
// Admin-Only CSRF-Protected AJAX API for Bulk Import & Export Centre
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/import_engine.php';

header('Content-Type: application/json; charset=utf-8');

if (current_role() !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Administrator authorization required.']);
    exit;
}

hms_ensure_import_tables($con);

$action = $_POST['action'] ?? '';
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Security check failed (invalid CSRF token).']);
    exit;
}

$actor = $_SESSION['username'] ?? 'admin';
$modules = hms_import_modules();
$tmpDir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'hms_imports';
if (!is_dir($tmpDir)) @mkdir($tmpDir, 0700, true);

try {
    // 1. UPLOAD & AUTO-DETECT COLUMNS
    if ($action === 'upload') {
        $module = $_POST['module'] ?? '';
        if (!isset($modules[$module])) throw new RuntimeException('Unsupported import module.');
        if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Please upload a valid CSV or XLSX file.');
        }

        $origName = basename((string)$_FILES['file']['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xlsx'], true)) {
            throw new RuntimeException('Only .csv and .xlsx files are allowed.');
        }
        if ($_FILES['file']['size'] > 15 * 1024 * 1024) {
            throw new RuntimeException('File size exceeds the 15 MB limit.');
        }

        $randName = 'job_' . bin2hex(random_bytes(12)) . '.' . $ext;
        $destPath = $tmpDir . DIRECTORY_SEPARATOR . $randName;
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $destPath)) {
            throw new RuntimeException('Unable to store uploaded file.');
        }

        $parsed = hms_read_spreadsheet($destPath, $ext, 10000);
        if (empty($parsed['headers']) || $parsed['total_rows'] === 0) {
            @unlink($destPath);
            throw new RuntimeException('The uploaded file contains no data rows.');
        }

        $autoMap = hms_auto_map_columns($parsed['headers'], $module);

        // Save job metadata
        $st = $con->prepare('INSERT INTO import_jobs (module, file_name, file_type, uploaded_by, status, total_rows) VALUES (?, ?, ?, ?, "uploaded", ?)');
        $tot = (int)$parsed['total_rows'];
        $st->bind_param('ssssi', $module, $origName, $ext, $actor, $tot);
        $st->execute();
        $jobId = (int)$st->insert_id;
        $st->close();

        // Store temp parsed filename in session bound to jobId
        $_SESSION['_hms_import_files'][$jobId] = $destPath;
        hms_audit($con, $jobId, $actor, 'UPLOAD', $module, "Uploaded {$origName} ({$tot} rows)");

        echo json_encode([
            'ok' => true,
            'job_id' => $jobId,
            'file_name' => $origName,
            'file_size' => (int)$_FILES['file']['size'],
            'total_rows' => $tot,
            'headers' => $parsed['headers'],
            'sample_rows' => array_slice($parsed['rows'], 0, 5),
            'auto_mapping' => $autoMap,
            'fields' => $modules[$module]['fields'],
        ]);
        exit;
    }

    // 2. VALIDATE ALL ROWS & STAGE IN MYSQL
    if ($action === 'validate') {
        $jobId = (int)($_POST['job_id'] ?? 0);
        $dupMode = in_array($_POST['duplicate_mode'] ?? 'skip', ['skip', 'update', 'new_only', 'cancel_on_error'], true) ? $_POST['duplicate_mode'] : 'skip';
        $mapping = json_decode($_POST['mapping'] ?? '{}', true) ?: [];

        $jst = $con->prepare('SELECT * FROM import_jobs WHERE id = ? LIMIT 1');
        $jst->bind_param('i', $jobId); $jst->execute();
        $job = $jst->get_result()->fetch_assoc(); $jst->close();
        if (!$job) throw new RuntimeException('Import job not found.');

        $filePath = $_SESSION['_hms_import_files'][$jobId] ?? '';
        if (!$filePath || !is_file($filePath)) {
            throw new RuntimeException('Temporary upload file expired. Please upload again.');
        }

        $module = $job['module'];
        $parsed = hms_read_spreadsheet($filePath, $job['file_type'], 10000);

        // Check mandatory mappings exist
        foreach ($modules[$module]['fields'] as $key => $fMeta) {
            if ($fMeta['required'] && (!isset($mapping[$key]) || $mapping[$key] === '')) {
                throw new RuntimeException('Please map required field: ' . $fMeta['label']);
            }
        }

        // Clear any previous staging for this job
        $con->query("DELETE FROM import_job_rows WHERE job_id = $jobId");
        $con->query("DELETE FROM import_errors WHERE job_id = $jobId");

        $seenKeys = [];
        $validCnt = 0; $invalidCnt = 0; $dupCnt = 0; $updateCnt = 0;
        $preview = [];

        $insRow = $con->prepare('INSERT INTO import_job_rows (job_id, row_num, row_status, payload_json, error_message) VALUES (?, ?, ?, ?, ?)');
        $insErr = $con->prepare('INSERT INTO import_errors (job_id, row_num, field_name, error_message, raw_data_json) VALUES (?, ?, ?, ?, ?)');

        $con->begin_transaction();
        foreach ($parsed['rows'] as $idx => $rawRow) {
            $rowNum = $idx + 2; // Excel row number (header = row 1)
            $mapped = [];
            foreach ($mapping as $fieldKey => $colIdx) {
                $mapped[$fieldKey] = ($colIdx !== '' && isset($rawRow[(int)$colIdx])) ? $rawRow[(int)$colIdx] : '';
            }
            $res = hms_validate_import_row($con, $module, $mapped, $rowNum, $seenKeys, $dupMode);
            $rStatus = $res['status'];
            $errText = $res['errors'] ? implode('; ', array_column($res['errors'], 1)) : '';
            $pJson = json_encode($res['data']);

            if ($rStatus === 'valid') $validCnt++;
            elseif ($rStatus === 'update') $updateCnt++;
            elseif ($rStatus === 'duplicate') $dupCnt++;
            else $invalidCnt++;

            $insRow->bind_param('iisss', $jobId, $rowNum, $rStatus, $pJson, $errText);
            $insRow->execute();

            if ($res['errors']) {
                $rawJson = json_encode($rawRow);
                foreach ($res['errors'] as [$fName, $msg]) {
                    $insErr->bind_param('iisss', $jobId, $rowNum, $fName, $msg, $rawJson);
                    $insErr->execute();
                }
            }

            if (count($preview) < 25) {
                $preview[] = ['row_num' => $rowNum, 'status' => $rStatus, 'data' => $res['data'], 'error' => $errText];
            }
        }
        $con->commit();
        $insRow->close();
        $insErr->close();

        // Update job metadata
        $mapJson = json_encode($mapping);
        $tot = count($parsed['rows']);
        $uJob = $con->prepare("UPDATE import_jobs SET duplicate_mode = ?, mapping_json = ?, status = 'validated', total_rows = ?, valid_rows = ?, duplicate_rows = ?, failed_rows = ? WHERE id = ?");
        $uJob->bind_param('ssiiiii', $dupMode, $mapJson, $tot, $validCnt, $dupCnt, $invalidCnt, $jobId);
        $uJob->execute();
        $uJob->close();

        echo json_encode([
            'ok' => true,
            'job_id' => $jobId,
            'summary' => [
                'total' => $tot,
                'valid' => $validCnt,
                'update' => $updateCnt,
                'duplicate' => $dupCnt,
                'invalid' => $invalidCnt,
            ],
            'preview' => $preview,
        ]);
        exit;
    }

    // 3. PROCESS ONE BATCH (REAL DB TRANSACTION + PROGRESS)
    if ($action === 'process_batch') {
        $jobId = (int)($_POST['job_id'] ?? 0);
        $batchSize = max(10, min(500, (int)($_POST['batch_size'] ?? 150)));
        $res = hms_process_import_batch($con, $jobId, $batchSize);

        if ($res['done']) {
            // Delete temp file after successful completion
            $filePath = $_SESSION['_hms_import_files'][$jobId] ?? '';
            if ($filePath && is_file($filePath)) @unlink($filePath);
            unset($_SESSION['_hms_import_files'][$jobId]);
            hms_audit($con, $jobId, $actor, 'COMPLETE', $res['job']['module'], "Inserted: {$res['job']['inserted_rows']}, Updated: {$res['job']['updated_rows']}, Failed: {$res['job']['failed_rows']}, Duplicates: {$res['job']['duplicate_rows']}");
        }

        $j = $res['job'];
        $pct = $j['total_rows'] > 0 ? round(($j['processed_rows'] / $j['total_rows']) * 100) : 100;
        echo json_encode([
            'ok' => true,
            'done' => $res['done'],
            'remaining' => $res['remaining'],
            'progress' => $pct,
            'job' => $j,
        ]);
        exit;
    }

    // 4. SAFE ROLLBACK FOR UNMODIFIED, UNLINKED INSERTED ROWS
    if ($action === 'rollback') {
        $jobId = (int)($_POST['job_id'] ?? 0);
        $jst = $con->prepare('SELECT * FROM import_jobs WHERE id = ? LIMIT 1');
        $jst->bind_param('i', $jobId); $jst->execute();
        $job = $jst->get_result()->fetch_assoc(); $jst->close();
        if (!$job || $job['status'] === 'rolled_back') throw new RuntimeException('Job not eligible for rollback.');

        $module = $job['module'];
        $rows = $con->query("SELECT target_record_id FROM import_job_rows WHERE job_id = $jobId AND action_taken = 'inserted' AND target_record_id IS NOT NULL")->fetch_all(MYSQLI_ASSOC);
        $removed = 0; $blocked = 0;
        foreach ($rows as $r) {
            $id = (int)$r['target_record_id'];
            if ($module === 'doctors') {
                $doc = $con->query("SELECT username FROM doctb WHERE id = $id LIMIT 1")->fetch_assoc();
                if (!$doc) continue;
                $un = $con->real_escape_string($doc['username']);
                $linked = (int)$con->query("SELECT COUNT(*) FROM appointmenttb WHERE LOWER(doctor) = LOWER('$un')")->fetch_row()[0];
                if ($linked > 0) { $blocked++; continue; }
                $con->query("DELETE FROM doctb WHERE id = $id");
                $removed++;
            } elseif ($module === 'patients') {
                $linked = (int)$con->query("SELECT COUNT(*) FROM appointmenttb WHERE pid = $id")->fetch_row()[0];
                if ($linked > 0) { $blocked++; continue; }
                $con->query("DELETE FROM patreg WHERE pid = $id");
                $removed++;
            } elseif ($module === 'appointments') {
                $linked = (int)$con->query("SELECT COUNT(*) FROM prestb WHERE ID = $id")->fetch_row()[0];
                if ($linked > 0) { $blocked++; continue; }
                $con->query("DELETE FROM appointmenttb WHERE ID = $id AND payment_status = 'Pending'");
                $removed++;
            }
        }
        $con->query("UPDATE import_jobs SET status = 'rolled_back' WHERE id = $jobId");
        hms_audit($con, $jobId, $actor, 'ROLLBACK', $module, "Removed {$removed} unlinked records; preserved {$blocked} linked records.");
        echo json_encode(['ok' => true, 'removed' => $removed, 'blocked' => $blocked]);
        exit;
    }

    throw new RuntimeException('Unknown API action.');
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
