<?php
require_once __DIR__ . '/include/bootstrap.php';

if (isset($_POST['patsub'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Please refresh the page and try signing in again.');
        header('Location: index1.php?tab=patient');
        exit;
    }

    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password2'] ?? '');

    if ($email === '' || $password === '') {
        set_flash('warning', 'Missing Credentials', 'Please enter both your email address and password.');
        header('Location: index1.php?tab=patient');
        exit;
    }

    $stmt = $con->prepare('SELECT pid, fname, lname, gender, email, contact, password FROM patreg WHERE LOWER(email) = LOWER(?) LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if ($row && verify_and_upgrade_password($con, $password, $row['password'], 'patreg', 'pid', (int)$row['pid'])) {
        session_regenerate_id(true);
        $_SESSION['role'] = 'patient';
        $_SESSION['pid'] = (int)$row['pid'];
        $_SESSION['username'] = $row['fname'] . ' ' . $row['lname'];
        $_SESSION['fname'] = $row['fname'];
        $_SESSION['lname'] = $row['lname'];
        $_SESSION['gender'] = $row['gender'];
        $_SESSION['contact'] = $row['contact'];
        $_SESSION['email'] = $row['email'];
        unset($_SESSION['dname']);
        set_flash('success', 'Welcome Back', 'Signed in as ' . $row['fname'] . ' ' . $row['lname'] . '.');
        header('Location: admin-panel.php');
        exit;
    }

    set_flash('error', 'Invalid Credentials', 'The email or password you entered is incorrect.');
    header('Location: index1.php?tab=patient');
    exit;
}

if (isset($_POST['update_data']) && current_role() === 'admin') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Invalid request token.');
        header('Location: admin-panel1.php');
        exit;
    }
    $appId = (int)($_POST['appointment_id'] ?? 0);
    $status = trim($_POST['status'] ?? 'Paid');
    $method = trim($_POST['payment_method'] ?? 'Cash');
    if ($appId > 0) {
        $stmt = $con->prepare('UPDATE appointmenttb SET payment_status = ?, payment_method = ?, payment_date = NOW() WHERE ID = ?');
        $stmt->bind_param('ssi', $status, $method, $appId);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Payment Updated', 'Payment status saved successfully.');
    }
    header('Location: admin-panel1.php?view=appointments');
    exit;
}
