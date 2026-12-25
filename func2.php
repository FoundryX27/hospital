<?php
require_once __DIR__ . '/include/bootstrap.php';

if (isset($_POST['patsub1'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Please refresh the page and try registering again.');
        header('Location: register.php');
        exit;
    }

    $fname = trim($_POST['fname'] ?? '');
    $lname = trim($_POST['lname'] ?? '');
    $gender = in_array($_POST['gender'] ?? '', ['Male', 'Female', 'Other'], true) ? $_POST['gender'] : 'Male';
    $email = strtolower(trim($_POST['email'] ?? ''));
    $contact = preg_replace('/\D+/', '', $_POST['contact'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $cpassword = (string)($_POST['cpassword'] ?? '');

    if ($fname === '' || $lname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Invalid Details', 'Please provide a valid first name, last name, and email address.');
        header('Location: register.php');
        exit;
    }

    if (strlen($contact) < 10 || strlen($contact) > 15) {
        set_flash('error', 'Invalid Phone Number', 'Please enter a valid 10-digit contact number.');
        header('Location: register.php');
        exit;
    }

    if (strlen($password) < 6) {
        set_flash('error', 'Weak Password', 'Password must be at least 6 characters long.');
        header('Location: register.php');
        exit;
    }

    if ($password !== $cpassword) {
        set_flash('error', 'Password Mismatch', 'Password and Confirm Password do not match.');
        header('Location: register.php');
        exit;
    }

    // Duplicate email prevention
    $dup = $con->prepare('SELECT pid FROM patreg WHERE LOWER(email) = LOWER(?) LIMIT 1');
    $dup->bind_param('s', $email);
    $dup->execute();
    $dup->store_result();
    if ($dup->num_rows > 0) {
        $dup->close();
        set_flash('warning', 'Email Already Registered', 'An account with this email already exists. Please sign in instead.');
        header('Location: index1.php?tab=patient');
        exit;
    }
    $dup->close();

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $con->prepare('INSERT INTO patreg (fname, lname, gender, email, contact, password, cpassword) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sssssss', $fname, $lname, $gender, $email, $contact, $hash, $hash);

    if ($stmt->execute()) {
        $newPid = (int)$stmt->insert_id;
        $stmt->close();
        session_regenerate_id(true);
        $_SESSION['role'] = 'patient';
        $_SESSION['pid'] = $newPid;
        $_SESSION['username'] = $fname . ' ' . $lname;
        $_SESSION['fname'] = $fname;
        $_SESSION['lname'] = $lname;
        $_SESSION['gender'] = $gender;
        $_SESSION['contact'] = $contact;
        $_SESSION['email'] = $email;
        unset($_SESSION['dname']);
        set_flash('success', 'Account Created', 'Welcome to Global Hospitals, ' . $fname . '!');
        header('Location: admin-panel.php');
        exit;
    }

    $stmt->close();
    set_flash('error', 'Registration Failed', 'Unable to create your account right now. Please try again.');
    header('Location: register.php');
    exit;
}
