<?php
require_once __DIR__ . '/include/bootstrap.php';

if (isset($_POST['btnSubmit'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Please refresh the page and submit your enquiry again.');
        header('Location: index.php#contact');
        exit;
    }

    $name = trim($_POST['txtName'] ?? '');
    $email = trim($_POST['txtEmail'] ?? '');
    $contact = preg_replace('/\D+/', '', $_POST['txtPhone'] ?? '');
    $message = trim($_POST['txtMsg'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        set_flash('error', 'Incomplete Form', 'Please fill in your name, a valid email address, and your message.');
        header('Location: index.php#contact');
        exit;
    }

    $stmt = $con->prepare('INSERT INTO contact (name, email, contact, message) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('ssss', $name, $email, $contact, $message);
    if ($stmt->execute()) {
        set_flash('success', 'Enquiry Sent', 'Thank you, ' . $name . '. Our hospital desk will contact you shortly.');
    } else {
        set_flash('error', 'Submission Failed', 'Unable to send your enquiry right now.');
    }
    $stmt->close();

    $redirect = ($_POST['return_to'] ?? '') === 'contact' ? 'contact.php' : 'index.php#contact';
    header('Location: ' . $redirect);
    exit;
}

header('Location: index.php#contact');
exit;
