<?php
// Core Import & Export Engine: Auto-migration, field definitions, mapping, validation, batch execution
require_once __DIR__ . '/xlsx_helper.php';

function hms_ensure_import_tables(mysqli $con): void {
    static $done = false;
    if ($done) return;
    $done = true;

    $sqlFile = dirname(__DIR__) . '/migrations/import_export_v1.sql';
    if (is_file($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        foreach (explode(';', $sql) as $stmt) {
            $stmt = trim($stmt);
            if ($stmt !== '') @$con->query($stmt);
        }
    }

    // Add non-destructive optional columns for rich Doctor & Patient templates
    require_once __DIR__ . '/db_migrate.php';
    $docCols = [
        'gender' => "VARCHAR(15) NULL DEFAULT NULL",
        'phone' => "VARCHAR(20) NULL DEFAULT NULL",
        'med_reg_no' => "VARCHAR(60) NULL DEFAULT NULL",
        'address' => "VARCHAR(255) NULL DEFAULT NULL",
        'joining_date' => "DATE NULL DEFAULT NULL",
        'account_status' => "VARCHAR(25) NOT NULL DEFAULT 'Active'",
    ];
    foreach ($docCols as $col => $def) {
        if (!hms_column_exists($con, 'doctb', $col)) {
            @$con->query("ALTER TABLE doctb ADD COLUMN `$col` $def");
        }
    }

    $patCols = [
        'dob' => "DATE NULL DEFAULT NULL",
        'blood_group' => "VARCHAR(10) NULL DEFAULT NULL",
        'address' => "VARCHAR(255) NULL DEFAULT NULL",
        'city' => "VARCHAR(80) NULL DEFAULT NULL",
        'state' => "VARCHAR(80) NULL DEFAULT NULL",
        'pin_code' => "VARCHAR(15) NULL DEFAULT NULL",
        'emergency_contact_name' => "VARCHAR(100) NULL DEFAULT NULL",
        'emergency_contact_phone' => "VARCHAR(20) NULL DEFAULT NULL",
        'account_status' => "VARCHAR(25) NOT NULL DEFAULT 'Active'",
    ];
    foreach ($patCols as $col => $def) {
        if (!hms_column_exists($con, 'patreg', $col)) {
            @$con->query("ALTER TABLE patreg ADD COLUMN `$col` $def");
        }
    }
}

function hms_import_modules(): array {
    return [
        'doctors' => [
            'label' => 'Doctors',
            'icon' => 'stethoscope',
            'color' => '#0D9488',
            'bg' => '#ECFDF5',
            'table' => 'doctb',
            'desc' => 'Import medical staff profiles, departments, fees & schedules.',
            'fields' => [
                'username' => ['label' => 'Full Name', 'required' => true, 'aliases' => ['doctor name', 'full name', 'name', 'doctor', 'username']],
                'email' => ['label' => 'Email Address', 'required' => true, 'aliases' => ['email address', 'email id', 'email', 'e-mail']],
                'phone' => ['label' => 'Phone Number', 'required' => false, 'aliases' => ['phone number', 'phone', 'mobile', 'contact', 'contact number']],
                'gender' => ['label' => 'Gender', 'required' => false, 'aliases' => ['gender', 'sex']],
                'spec' => ['label' => 'Specialization', 'required' => true, 'aliases' => ['specialization', 'speciality', 'department', 'dept', 'spec']],
                'qualifications' => ['label' => 'Qualification', 'required' => false, 'aliases' => ['qualification', 'qualifications', 'degree']],
                'experience_years' => ['label' => 'Experience in Years', 'required' => false, 'aliases' => ['experience in years', 'experience', 'exp', 'years']],
                'med_reg_no' => ['label' => 'Medical Registration Number', 'required' => false, 'aliases' => ['medical registration number', 'reg no', 'registration number', 'license']],
                'docFees' => ['label' => 'Consultation Fee', 'required' => true, 'aliases' => ['consultation fee', 'fees', 'fee', 'docfees', 'price']],
                'availability' => ['label' => 'Available Days / Hours', 'required' => false, 'aliases' => ['available days', 'availability', 'schedule', 'hours']],
                'address' => ['label' => 'Address', 'required' => false, 'aliases' => ['address', 'location']],
                'joining_date' => ['label' => 'Joining Date', 'required' => false, 'aliases' => ['joining date', 'join date', 'date of joining']],
                'account_status' => ['label' => 'Account Status', 'required' => false, 'aliases' => ['account status', 'status']],
            ],
            'sample_rows' => [
                ['Rajesh Verma', 'rajesh.verma.demo@example.com', '9876543210', 'Male', 'Cardiologist', 'MBBS, MD', '12', 'MCI-2014-8821', '900', 'Mon - Fri, 09:00 AM - 04:00 PM', 'Main Campus', '2024-01-15', 'Pending Activation'],
                ['Meera Nair', 'meera.nair.demo@example.com', '9876543211', 'Female', 'Neurologist', 'MBBS, DM', '9', 'MCI-2017-5540', '1200', 'Mon - Sat, 10:00 AM - 05:00 PM', 'Block B', '2024-06-01', 'Pending Activation'],
            ],
        ],
        'patients' => [
            'label' => 'Patients',
            'icon' => 'users',
            'color' => '#2563EB',
            'bg' => '#EFF6FF',
            'table' => 'patreg',
            'desc' => 'Import patient registrations, contacts & emergency details.',
            'fields' => [
                'fname' => ['label' => 'First Name', 'required' => true, 'aliases' => ['first name', 'fname', 'given name']],
                'lname' => ['label' => 'Last Name', 'required' => true, 'aliases' => ['last name', 'lname', 'surname', 'family name']],
                'email' => ['label' => 'Email Address', 'required' => true, 'aliases' => ['email address', 'email id', 'email', 'e-mail']],
                'contact' => ['label' => 'Phone Number', 'required' => true, 'aliases' => ['phone number', 'phone', 'mobile', 'contact', 'contact number']],
                'gender' => ['label' => 'Gender', 'required' => true, 'aliases' => ['gender', 'sex']],
                'dob' => ['label' => 'Date of Birth', 'required' => false, 'aliases' => ['date of birth', 'dob', 'birth date']],
                'blood_group' => ['label' => 'Blood Group', 'required' => false, 'aliases' => ['blood group', 'blood']],
                'address' => ['label' => 'Address', 'required' => false, 'aliases' => ['address', 'street']],
                'city' => ['label' => 'City', 'required' => false, 'aliases' => ['city']],
                'state' => ['label' => 'State', 'required' => false, 'aliases' => ['state']],
                'pin_code' => ['label' => 'PIN Code', 'required' => false, 'aliases' => ['pin code', 'pincode', 'zip', 'postal code']],
                'emergency_contact_name' => ['label' => 'Emergency Contact Name', 'required' => false, 'aliases' => ['emergency contact name', 'emergency name']],
                'emergency_contact_phone' => ['label' => 'Emergency Contact Number', 'required' => false, 'aliases' => ['emergency contact number', 'emergency phone']],
                'account_status' => ['label' => 'Account Status', 'required' => false, 'aliases' => ['account status', 'status']],
            ],
            'sample_rows' => [
                ['Aarav', 'Sharma', 'aarav.sharma.demo@example.com', '9811122233', 'Male', '1994-05-12', 'O+', '12 MG Road', 'Bengaluru', 'Karnataka', '560001', 'Priya Sharma', '9811122234', 'Pending Activation'],
                ['Divya', 'Iyer', 'divya.iyer.demo@example.com', '9822233344', 'Female', '1990-11-24', 'A+', '45 Park Lane', 'Chennai', 'Tamil Nadu', '600001', 'Karthik Iyer', '9822233345', 'Pending Activation'],
            ],
        ],
        'appointments' => [
            'label' => 'Appointments',
            'icon' => 'calendar-check',
            'color' => '#7C3AED',
            'bg' => '#F3E8FF',
            'table' => 'appointmenttb',
            'desc' => 'Import scheduled appointments with conflict validation.',
            'fields' => [
                'pid' => ['label' => 'Patient ID', 'required' => true, 'aliases' => ['patient id', 'pid']],
                'doctor' => ['label' => 'Doctor Name', 'required' => true, 'aliases' => ['doctor name', 'doctor', 'doctor username']],
                'appdate' => ['label' => 'Appointment Date', 'required' => true, 'aliases' => ['appointment date', 'date', 'appdate']],
                'apptime' => ['label' => 'Appointment Time', 'required' => true, 'aliases' => ['appointment time', 'time', 'apptime']],
                'approval_status' => ['label' => 'Appointment Status', 'required' => false, 'aliases' => ['appointment status', 'status']],
            ],
            'sample_rows' => [
                ['1', 'Dinesh', '2026-12-28', '10:00:00', 'Pending'],
                ['2', 'Ganesh', '2026-12-29', '11:00:00', 'Pending'],
            ],
        ],
    ];
}

function hms_auto_map_columns(array $headers, string $module): array {
    $modules = hms_import_modules();
    $fields = $modules[$module]['fields'] ?? [];
    $mapping = [];
    foreach ($fields as $key => $meta) {
        $mapping[$key] = '';
        $targets = array_merge([$meta['label'], $key], $meta['aliases']);
        $targetsNorm = array_map(fn($t) => preg_replace('/[^a-z0-9]/', '', strtolower($t)), $targets);
        foreach ($headers as $idx => $hdr) {
            $hNorm = preg_replace('/[^a-z0-9]/', '', strtolower((string)$hdr));
            if ($hNorm !== '' && in_array($hNorm, $targetsNorm, true)) {
                $mapping[$key] = (string)$idx;
                break;
            }
        }
    }
    return $mapping;
}

function hms_normalize_date(?string $raw): ?string {
    $raw = trim((string)$raw);
    if ($raw === '') return null;
    if (is_numeric($raw) && (float)$raw > 1000 && (float)$raw < 90000) {
        return hms_excel_serial_to_date((float)$raw);
    }
    $ts = strtotime($raw);
    if ($ts === false) return null;
    return date('Y-m-d', $ts);
}

function hms_normalize_time(?string $raw): ?string {
    $raw = trim((string)$raw);
    if ($raw === '') return null;
    if (is_numeric($raw) && (float)$raw >= 0 && (float)$raw < 1) {
        $secs = (int)round((float)$raw * 86400);
        return gmdate('H:i:s', $secs);
    }
    $ts = strtotime($raw);
    if ($ts === false) return null;
    return date('H:i:s', $ts);
}

function hms_audit(mysqli $con, ?int $jobId, string $actor, string $action, string $module, string $details): void {
    $stmt = $con->prepare('INSERT INTO import_audit_logs (job_id, actor, action, module, details) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('issss', $jobId, $actor, $action, $module, $details);
    $stmt->execute();
    $stmt->close();
}

function hms_validate_import_row(mysqli $con, string $module, array $data, int $rowNum, array &$seenKeys, string $dupMode): array {
    $errors = [];
    $isDuplicate = false;
    $existingId = null;

    if ($module === 'doctors') {
        $name = trim($data['username'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $spec = trim($data['spec'] ?? '');
        $fee = $data['docFees'] ?? '';
        $phone = preg_replace('/\D+/', '', $data['phone'] ?? '');
        $exp = trim($data['experience_years'] ?? '');
        $regNo = trim($data['med_reg_no'] ?? '');

        if ($name === '') $errors[] = ['username', "Row {$rowNum} — Doctor name is required."];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = ['email', "Row {$rowNum} — Invalid or missing email address."];
        if ($spec === '') $errors[] = ['spec', "Row {$rowNum} — Specialization/Department is required."];
        if ($fee === '' || !is_numeric($fee) || (float)$fee < 0) $errors[] = ['docFees', "Row {$rowNum} — Consultation fee must be a non-negative number."];
        if ($phone !== '' && (strlen($phone) < 10 || strlen($phone) > 15)) $errors[] = ['phone', "Row {$rowNum} — Invalid phone number."];
        if ($exp !== '' && (!is_numeric($exp) || (int)$exp < 0 || (int)$exp > 80)) $errors[] = ['experience_years', "Row {$rowNum} — Experience years must be between 0 and 80."];

        if ($email !== '' && isset($seenKeys['email:' . $email])) {
            $isDuplicate = true;
            $errors[] = ['email', "Row {$rowNum} — Duplicate email inside uploaded file."];
        }
        if ($regNo !== '' && isset($seenKeys['reg:' . strtolower($regNo)])) {
            $isDuplicate = true;
            $errors[] = ['med_reg_no', "Row {$rowNum} — Duplicate medical registration number in file."];
        }

        if (!$errors) {
            $st = $con->prepare('SELECT id FROM doctb WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $st->bind_param('s', $email); $st->execute(); $st->bind_result($existingId);
            if ($st->fetch()) $isDuplicate = true;
            $st->close();
        }
        if ($email !== '') $seenKeys['email:' . $email] = true;
        if ($regNo !== '') $seenKeys['reg:' . strtolower($regNo)] = true;
        $data['email'] = $email;
        $data['phone'] = $phone;
        $data['docFees'] = is_numeric($fee) ? (int)$fee : 0;
        $data['joining_date'] = hms_normalize_date($data['joining_date'] ?? null);
        // Never allow privileged status/password overwrites from spreadsheets
        $data['account_status'] = in_array($data['account_status'] ?? '', ['Active', 'Inactive', 'Pending Activation'], true) ? $data['account_status'] : 'Pending Activation';

    } elseif ($module === 'patients') {
        $fname = trim($data['fname'] ?? '');
        $lname = trim($data['lname'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $phone = preg_replace('/\D+/', '', $data['contact'] ?? '');
        $gender = trim($data['gender'] ?? 'Male');

        if ($fname === '') $errors[] = ['fname', "Row {$rowNum} — First name is required."];
        if ($lname === '') $errors[] = ['lname', "Row {$rowNum} — Last name is required."];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = ['email', "Row {$rowNum} — Invalid or missing email address."];
        if (strlen($phone) < 10 || strlen($phone) > 15) $errors[] = ['contact', "Row {$rowNum} — Phone number must be 10-15 digits."];
        if (!in_array(ucfirst(strtolower($gender)), ['Male', 'Female', 'Other'], true)) {
            $errors[] = ['gender', "Row {$rowNum} — Gender must be Male, Female, or Other."];
        }

        if ($email !== '' && isset($seenKeys['email:' . $email])) {
            $isDuplicate = true;
            $errors[] = ['email', "Row {$rowNum} — Duplicate email inside uploaded file."];
        }
        if (!$errors) {
            $st = $con->prepare('SELECT pid FROM patreg WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $st->bind_param('s', $email); $st->execute(); $st->bind_result($existingId);
            if ($st->fetch()) $isDuplicate = true;
            $st->close();
        }
        if ($email !== '') $seenKeys['email:' . $email] = true;
        $data['email'] = $email;
        $data['contact'] = $phone;
        $data['gender'] = ucfirst(strtolower($gender));
        $data['dob'] = hms_normalize_date($data['dob'] ?? null);
        $data['account_status'] = in_array($data['account_status'] ?? '', ['Active', 'Inactive', 'Pending Activation'], true) ? $data['account_status'] : 'Pending Activation';

    } elseif ($module === 'appointments') {
        $pid = (int)($data['pid'] ?? 0);
        $doctor = trim($data['doctor'] ?? '');
        $date = hms_normalize_date($data['appdate'] ?? null);
        $time = hms_normalize_time($data['apptime'] ?? null);

        if ($pid <= 0) $errors[] = ['pid', "Row {$rowNum} — Valid Patient ID is required."];
        if ($doctor === '') $errors[] = ['doctor', "Row {$rowNum} — Doctor name is required."];
        if (!$date) $errors[] = ['appdate', "Row {$rowNum} — Invalid appointment date."];
        if (!$time) $errors[] = ['apptime', "Row {$rowNum} — Invalid appointment time."];

        if (!$errors) {
            $ps = $con->prepare('SELECT pid FROM patreg WHERE pid = ? LIMIT 1');
            $ps->bind_param('i', $pid); $ps->execute(); $ps->store_result();
            if ($ps->num_rows === 0) $errors[] = ['pid', "Row {$rowNum} — Patient ID #{$pid} not found."];
            $ps->close();

            $ds = $con->prepare('SELECT username FROM doctb WHERE LOWER(username) = LOWER(?) LIMIT 1');
            $ds->bind_param('s', $doctor); $ds->execute(); $ds->store_result();
            if ($ds->num_rows === 0) $errors[] = ['doctor', "Row {$rowNum} — Doctor '{$doctor}' not found."];
            $ds->close();
        }

        $slotKey = strtolower($doctor) . '|' . $date . '|' . $time;
        if (isset($seenKeys['slot:' . $slotKey])) {
            $isDuplicate = true;
            $errors[] = ['apptime', "Row {$rowNum} — Duplicate appointment slot in file."];
        } elseif (!$errors) {
            $cs = $con->prepare("SELECT ID FROM appointmenttb WHERE LOWER(doctor) = LOWER(?) AND appdate = ? AND apptime = ? AND approval_status NOT IN ('Cancelled','Rejected') LIMIT 1");
            $cs->bind_param('sss', $doctor, $date, $time); $cs->execute(); $cs->bind_result($existingId);
            if ($cs->fetch()) $isDuplicate = true;
            $cs->close();
        }
        $seenKeys['slot:' . $slotKey] = true;
        $data['appdate'] = $date;
        $data['apptime'] = $time;
        // Imported appointments are NEVER marked paid automatically
        $data['approval_status'] = in_array($data['approval_status'] ?? '', ['Pending', 'Approved'], true) ? $data['approval_status'] : 'Pending';
    }

    if ($errors) {
        return ['status' => 'invalid', 'errors' => $errors, 'existing_id' => $existingId, 'data' => $data];
    }
    if ($isDuplicate) {
        $status = ($dupMode === 'update' && $module !== 'appointments') ? 'update' : 'duplicate';
        return ['status' => $status, 'errors' => [['duplicate', "Row {$rowNum} — Record already exists."]], 'existing_id' => $existingId, 'data' => $data];
    }
    return ['status' => 'valid', 'errors' => [], 'existing_id' => null, 'data' => $data];
}

function hms_process_import_batch(mysqli $con, int $jobId, int $batchSize = 150): array {
    $jst = $con->prepare('SELECT * FROM import_jobs WHERE id = ? LIMIT 1');
    $jst->bind_param('i', $jobId);
    $jst->execute();
    $job = $jst->get_result()->fetch_assoc();
    $jst->close();
    if (!$job) throw new RuntimeException('Import job not found.');

    $module = $job['module'];
    $dupMode = $job['duplicate_mode'];

    $rst = $con->prepare('SELECT * FROM import_job_rows WHERE job_id = ? AND processed = 0 ORDER BY row_num ASC LIMIT ?');
    $rst->bind_param('ii', $jobId, $batchSize);
    $rst->execute();
    $rows = $rst->get_result()->fetch_all(MYSQLI_ASSOC);
    $rst->close();

    $inserted = 0; $updated = 0; $skipped = 0; $failed = 0; $dups = 0;

    $con->begin_transaction();
    try {
        foreach ($rows as $row) {
            $data = json_decode($row['payload_json'], true) ?: [];
            $status = $row['row_status'];
            $action = 'skipped';
            $targetId = null;

            if ($status === 'invalid') {
                $failed++;
                $action = 'failed';
            } elseif ($status === 'duplicate') {
                $dups++;
                $skipped++;
                $action = 'duplicate';
            } elseif ($status === 'update' && $dupMode === 'update') {
                if ($module === 'doctors') {
                    $st = $con->prepare('UPDATE doctb SET username = ?, spec = ?, docFees = ?, qualifications = COALESCE(NULLIF(?,""), qualifications), phone = COALESCE(NULLIF(?,""), phone), availability = COALESCE(NULLIF(?,""), availability) WHERE LOWER(email) = LOWER(?)');
                    $uName = $data['username']; $uSpec = $data['spec']; $uFee = (int)$data['docFees'];
                    $uQual = $data['qualifications'] ?? ''; $uPhone = $data['phone'] ?? ''; $uAvail = $data['availability'] ?? ''; $uEmail = $data['email'];
                    $st->bind_param('ssissss', $uName, $uSpec, $uFee, $uQual, $uPhone, $uAvail, $uEmail);
                    $st->execute(); $st->close();
                    $updated++; $action = 'updated';
                } elseif ($module === 'patients') {
                    $st = $con->prepare('UPDATE patreg SET fname = ?, lname = ?, contact = ?, gender = ?, city = COALESCE(NULLIF(?,""), city), state = COALESCE(NULLIF(?,""), state) WHERE LOWER(email) = LOWER(?)');
                    $pFn = $data['fname']; $pLn = $data['lname']; $pPh = $data['contact']; $pGn = $data['gender'];
                    $pCity = $data['city'] ?? ''; $pState = $data['state'] ?? ''; $pEmail = $data['email'];
                    $st->bind_param('sssssss', $pFn, $pLn, $pPh, $pGn, $pCity, $pState, $pEmail);
                    $st->execute(); $st->close();
                    $updated++; $action = 'updated';
                }
            } elseif ($status === 'valid') {
                if ($module === 'doctors') {
                    // Generate unpredictable hashed placeholder password (account starts Pending Activation)
                    $randHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
                    $st = $con->prepare('INSERT INTO doctb (username, password, email, spec, docFees, qualifications, experience_years, availability, gender, phone, med_reg_no, address, joining_date, account_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $uName = $data['username']; $uEmail = $data['email']; $uSpec = $data['spec']; $uFee = (int)$data['docFees'];
                    $uQual = $data['qualifications'] ?? null;
                    $uExp = ($data['experience_years'] ?? '') !== '' ? (int)$data['experience_years'] : null;
                    $uAvail = ($data['availability'] ?? '') !== '' ? $data['availability'] : 'Mon - Sat, 09:00 AM - 05:00 PM';
                    $uGen = $data['gender'] ?? null; $uPhone = $data['phone'] ?? null; $uReg = $data['med_reg_no'] ?? null;
                    $uAddr = $data['address'] ?? null; $uJoin = $data['joining_date'] ?? null; $uStatus = $data['account_status'] ?? 'Pending Activation';
                    $st->bind_param('ssssisisssssss', $uName, $randHash, $uEmail, $uSpec, $uFee, $uQual, $uExp, $uAvail, $uGen, $uPhone, $uReg, $uAddr, $uJoin, $uStatus);
                    if ($st->execute()) { $targetId = (int)$st->insert_id; $inserted++; $action = 'inserted'; } else { $failed++; $action = 'failed'; }
                    $st->close();
                } elseif ($module === 'patients') {
                    $randHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
                    $st = $con->prepare('INSERT INTO patreg (fname, lname, gender, email, contact, password, cpassword, dob, blood_group, address, city, state, pin_code, emergency_contact_name, emergency_contact_phone, account_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $fn = $data['fname']; $ln = $data['lname']; $gn = $data['gender']; $em = $data['email']; $ph = $data['contact'];
                    $dob = $data['dob'] ?? null; $bg = $data['blood_group'] ?? null; $addr = $data['address'] ?? null;
                    $city = $data['city'] ?? null; $state = $data['state'] ?? null; $pin = $data['pin_code'] ?? null;
                    $ecn = $data['emergency_contact_name'] ?? null; $ecp = $data['emergency_contact_phone'] ?? null;
                    $ast = $data['account_status'] ?? 'Pending Activation';
                    $st->bind_param('ssssssssssssssss', $fn, $ln, $gn, $em, $ph, $randHash, $randHash, $dob, $bg, $addr, $city, $state, $pin, $ecn, $ecp, $ast);
                    if ($st->execute()) { $targetId = (int)$st->insert_id; $inserted++; $action = 'inserted'; } else { $failed++; $action = 'failed'; }
                    $st->close();
                } elseif ($module === 'appointments') {
                    $pid = (int)$data['pid'];
                    $pRow = $con->query("SELECT fname, lname, gender, email, contact FROM patreg WHERE pid = $pid LIMIT 1")->fetch_assoc();
                    $dEsc = $con->real_escape_string($data['doctor']);
                    $dRow = $con->query("SELECT username, spec, docFees FROM doctb WHERE LOWER(username) = LOWER('$dEsc') LIMIT 1")->fetch_assoc();
                    if ($pRow && $dRow) {
                        $st = $con->prepare("INSERT INTO appointmenttb (pid, fname, lname, gender, email, contact, doctor, department, docFees, appdate, apptime, userStatus, doctorStatus, approval_status, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, ?, 'Pending')");
                        $st->bind_param('isssssssisss', $pid, $pRow['fname'], $pRow['lname'], $pRow['gender'], $pRow['email'], $pRow['contact'], $dRow['username'], $dRow['spec'], $dRow['docFees'], $data['appdate'], $data['apptime'], $data['approval_status']);
                        if ($st->execute()) {
                            $targetId = (int)$st->insert_id;
                            $rcpt = 'RCPT-' . str_pad((string)$targetId, 6, '0', STR_PAD_LEFT);
                            $con->query("UPDATE appointmenttb SET receipt_no = '$rcpt' WHERE ID = $targetId");
                            $inserted++; $action = 'inserted';
                        } else { $failed++; $action = 'failed'; }
                        $st->close();
                    } else { $failed++; $action = 'failed'; }
                }
            }

            $uRow = $con->prepare('UPDATE import_job_rows SET processed = 1, action_taken = ?, target_record_id = ? WHERE id = ?');
            $rid = (int)$row['id'];
            $uRow->bind_param('sii', $action, $targetId, $rid);
            $uRow->execute();
            $uRow->close();
        }
        $con->commit();
    } catch (Throwable $e) {
        $con->rollback();
        throw $e;
    }

    $processedNow = count($rows);
    $rem = (int)$con->query("SELECT COUNT(*) FROM import_job_rows WHERE job_id = $jobId AND processed = 0")->fetch_row()[0];
    $newStatus = $rem === 0 ? 'completed' : 'processing';

    $upd = $con->prepare("UPDATE import_jobs SET processed_rows = processed_rows + ?, inserted_rows = inserted_rows + ?, updated_rows = updated_rows + ?, skipped_rows = skipped_rows + ?, duplicate_rows = duplicate_rows + ?, failed_rows = failed_rows + ?, status = ?, completed_at = IF(?='completed', NOW(), completed_at) WHERE id = ?");
    $upd->bind_param('iiiiiissi', $processedNow, $inserted, $updated, $skipped, $dups, $failed, $newStatus, $newStatus, $jobId);
    $upd->execute();
    $upd->close();

    $updatedJob = $con->query("SELECT * FROM import_jobs WHERE id = $jobId")->fetch_assoc();
    return ['job' => $updatedJob, 'remaining' => $rem, 'done' => ($rem === 0)];
}
