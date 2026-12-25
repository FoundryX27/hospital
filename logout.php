<?php
require_once __DIR__ . '/include/bootstrap.php';
session_unset();
session_destroy();
session_start();
set_flash('info', 'Signed Out', 'You have been securely signed out.');
header('Location: index1.php?tab=patient');
exit;
