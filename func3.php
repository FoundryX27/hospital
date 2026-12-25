<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/saas_core.php';
hms_ensure_saas($con);

if (isset($_POST['adsub'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Please refresh the page and try again.');
        header('Location: index1.php?tab=admin');
        exit;
    }

    $username = trim($_POST['username1'] ?? '');
    $password = (string)($_POST['password2'] ?? '');

    if ($username === '' || $password === '') {
        set_flash('warning', 'Missing Credentials', 'Please enter your administrator username and password.');
        header('Location: index1.php?tab=admin');
        exit;
    }

    $stmt = $con->prepare('SELECT username, password, hospital_id FROM admintb WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if ($row && verify_and_upgrade_password($con, $password, $row['password'], 'admintb', 'username', $row['username'])) {
        session_regenerate_id(true);
        $_SESSION['role'] = 'admin';
        $_SESSION['username'] = $row['username'];
        $_SESSION['hospital_id'] = (int)($row['hospital_id'] ?? 1);
        unset($_SESSION['pid'], $_SESSION['dname'], $_SESSION['owner_id']);
        set_flash('success', 'Welcome Administrator', 'Signed in to your hospital administration console.');
        header('Location: admin-panel1.php');
        exit;
    }

    set_flash('error', 'Invalid Credentials', 'The administrator username or password is incorrect.');
    header('Location: index1.php?tab=admin');
    exit;
}
