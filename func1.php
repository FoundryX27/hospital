<?php
require_once __DIR__ . '/include/bootstrap.php';

if (isset($_POST['docsub1'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Please refresh the page and try again.');
        header('Location: index1.php?tab=doctor');
        exit;
    }

    $dname = trim($_POST['username3'] ?? '');
    $dpass = (string)($_POST['password3'] ?? '');

    if ($dname === '' || $dpass === '') {
        set_flash('warning', 'Missing Credentials', 'Please enter your username/email and password.');
        header('Location: index1.php?tab=doctor');
        exit;
    }

    $stmt = $con->prepare('SELECT id, username, email, spec, docFees, password FROM doctb WHERE LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?) LIMIT 1');
    $stmt->bind_param('ss', $dname, $dname);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if ($row && verify_and_upgrade_password($con, $dpass, $row['password'], 'doctb', 'id', (int)$row['id'])) {
        session_regenerate_id(true);
        $_SESSION['role'] = 'doctor';
        $_SESSION['did'] = (int)$row['id'];
        $_SESSION['dname'] = $row['username'];
        $_SESSION['demail'] = $row['email'];
        $_SESSION['dspec'] = $row['spec'];
        unset($_SESSION['pid']);
        set_flash('success', 'Welcome Back', 'Signed in as Dr. ' . $row['username'] . '.');
        header('Location: doctor-panel.php');
        exit;
    }

    set_flash('error', 'Invalid Credentials', 'The doctor username/email or password is incorrect.');
    header('Location: index1.php?tab=doctor');
    exit;
}

function display_docs() {
    global $con;
    $res = $con->query('SELECT username, spec, docFees FROM doctb ORDER BY username ASC');
    if (!$res) return;
    while ($row = $res->fetch_assoc()) {
        echo '<option value="' . e($row['username']) . '" data-value="' . e((string)$row['docFees']) . '" data-spec="' . e($row['spec']) . '">Dr. ' . e($row['username']) . ' (' . e($row['spec']) . ')</option>';
    }
}
