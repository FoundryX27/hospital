<?php
// Shared bootstrap: session, DB connection, CSRF, auth helpers, formatting
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/mail_service.php';
$dbHost = fx_env('DB_HOST', 'localhost');
$dbPort = (int)fx_env('DB_PORT', '3306');
$dbUser = fx_env('DB_USERNAME', 'root');
$dbPass = fx_env('DB_PASSWORD', '');
$dbName = fx_env('DB_DATABASE', 'myhmsdb');
$con = @mysqli_connect($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
if (!$con) {
    http_response_code(500);
    die('Database connection failed. Please check DB configuration and ensure MySQL is running.');
}
$con->set_charset('utf8mb4');

// Run lightweight schema migration check once per session
if (empty($_SESSION['_hms_migrated_v2'])) {
    require_once __DIR__ . '/db_migrate.php';
    hms_run_migrations($con);
    $_SESSION['_hms_migrated_v2'] = 1;
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool {
    if (empty($_SESSION['_csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['_csrf_token'], $token);
}

function set_flash(string $type, string $title, string $message): void {
    $_SESSION['_flash'] = [
        'type' => $type, // success, error, warning, info
        'title' => $title,
        'message' => $message,
    ];
}

function get_flash(): ?array {
    if (empty($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}

function verify_and_upgrade_password(mysqli $con, string $input, string $stored, string $table, string $idCol, $idVal): bool {
    $isHash = (strpos($stored, '$2y$') === 0 || strpos($stored, '$2a$') === 0 || strpos($stored, '$argon2') === 0);
    if ($isHash) {
        return password_verify($input, $stored);
    }
    // Legacy plaintext fallback with immediate automatic upgrade to password_hash()
    if (hash_equals($stored, $input)) {
        $newHash = password_hash($input, PASSWORD_DEFAULT);
        $allowedTables = [
            'admintb' => ['username'],
            'doctb' => ['id', 'username', 'email'],
            'patreg' => ['pid'],
        ];
        if (isset($allowedTables[$table]) && in_array($idCol, $allowedTables[$table], true)) {
            if ($table === 'patreg') {
                $stmt = $con->prepare("UPDATE patreg SET password = ?, cpassword = ? WHERE pid = ?");
                $stmt->bind_param('ssi', $newHash, $newHash, $idVal);
            } else {
                $stmt = $con->prepare("UPDATE `$table` SET password = ? WHERE `$idCol` = ?");
                $type = is_int($idVal) ? 'si' : 'ss';
                $stmt->bind_param($type, $newHash, $idVal);
            }
            $stmt->execute();
            $stmt->close();
        }
        return true;
    }
    return false;
}

function current_role(): ?string {
    if (!empty($_SESSION['role'])) {
        return $_SESSION['role'];
    }
    if (!empty($_SESSION['pid'])) {
        return 'patient';
    }
    if (!empty($_SESSION['dname'])) {
        return 'doctor';
    }
    if (!empty($_SESSION['username']) && empty($_SESSION['pid']) && empty($_SESSION['dname'])) {
        return 'admin';
    }
    return null;
}

function require_role(string $role): void {
    $active = current_role();
    if ($active !== $role) {
        set_flash('warning', 'Session Required', 'Please sign in to access that workspace.');
        header('Location: index1.php?tab=' . urlencode($role));
        exit;
    }
}

function hms_initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    if (!$parts) return 'U';
    $first = strtoupper(substr($parts[0], 0, 1));
    $last = count($parts) > 1 ? strtoupper(substr(end($parts), 0, 1)) : '';
    return $first . $last;
}

function hms_app_status(array $row): string {
    if (!empty($row['approval_status'])) {
        return $row['approval_status'];
    }
    if ((int)($row['userStatus'] ?? 1) === 0 || (int)($row['doctorStatus'] ?? 1) === 0) {
        return 'Cancelled';
    }
    return 'Pending';
}

function hms_status_badge(string $status): string {
    $map = [
        'Approved'  => ['badge-success', 'check-circle'],
        'Completed' => ['badge-teal', 'badge-check'],
        'Paid'      => ['badge-success', 'check-circle'],
        'Pending'   => ['badge-warning', 'clock'],
        'Cancelled' => ['badge-danger', 'x-circle'],
        'Rejected'  => ['badge-danger', 'ban'],
        'Active'    => ['badge-primary', 'activity'],
    ];
    [$cls, $icon] = $map[$status] ?? ['badge-neutral', 'circle'];
    return '<span class="hms-badge ' . $cls . '"><i data-lucide="' . $icon . '" class="icon-xs"></i>' . e($status) . '</span>';
}

function hms_format_date(?string $date): string {
    if (!$date || $date === '0000-00-00') return '—';
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : e($date);
}

function hms_format_time(?string $time): string {
    if (!$time) return '—';
    $ts = strtotime($time);
    return $ts ? date('h:i A', $ts) : e($time);
}

function hms_currency($amount): string {
    return '&#8377;' . number_format((float)$amount, 0);
}

function hms_dept_meta(string $spec): array {
    $s = strtolower(trim($spec));
    $catalog = [
        'cardio'   => ['icon' => 'heart-pulse', 'bg' => '#FEE2E2', 'color' => '#DC2626', 'desc' => 'Heart health, ECG, and preventive cardiac care.'],
        'neuro'    => ['icon' => 'brain',       'bg' => '#EDE9FE', 'color' => '#7C3AED', 'desc' => 'Brain, spine, and nervous system specialists.'],
        'pediatr'  => ['icon' => 'baby',        'bg' => '#FEF3C7', 'color' => '#B45309', 'desc' => 'Comprehensive care for infants, children & teens.'],
        'paediatr' => ['icon' => 'baby',        'bg' => '#FEF3C7', 'color' => '#B45309', 'desc' => 'Comprehensive care for infants, children & teens.'],
        'ortho'    => ['icon' => 'bone',        'bg' => '#DBEAFE', 'color' => '#2563EB', 'desc' => 'Joint, bone, fracture, and sports injury care.'],
        'dermat'   => ['icon' => 'sparkles',    'bg' => '#FCE7F3', 'color' => '#DB2777', 'desc' => 'Skin, hair, allergy, and cosmetic dermatology.'],
        'dent'     => ['icon' => 'smile',       'bg' => '#CCFBF1', 'color' => '#0D9488', 'desc' => 'Dental checkups, hygiene, and oral surgery.'],
        'ophthal'  => ['icon' => 'eye',         'bg' => '#E0F2FE', 'color' => '#0284C7', 'desc' => 'Vision care, eye exams, and retinal diagnostics.'],
        'general'  => ['icon' => 'stethoscope', 'bg' => '#ECFDF5', 'color' => '#059669', 'desc' => 'Primary consultations, diagnostics & checkups.'],
    ];
    foreach ($catalog as $key => $meta) {
        if (strpos($s, $key) !== false) return $meta;
    }
    return ['icon' => 'stethoscope', 'bg' => '#EFF6FF', 'color' => '#2563EB', 'desc' => 'Specialized outpatient consultations and care.'];
}
