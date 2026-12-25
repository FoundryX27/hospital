<?php
// Shared <head> fragment
// Usage: $pageTitle = '...'; $loadCharts = true; $loadFlatpickr = true; include __DIR__ . '/ui_head.php';
require_once __DIR__ . '/ui_shell.php';
$pageTitle = $pageTitle ?? 'foundryX — Smarter Healthcare. Seamless Automation.';
$loadCharts = $loadCharts ?? false;
$loadFlatpickr = $loadFlatpickr ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#003DE0">
  <title><?php echo e($pageTitle); ?></title>
  <link rel="icon" type="image/png" href="assets/brand/foundryx-mark.png">
  <link rel="apple-touch-icon" href="assets/brand/foundryx-icon-192.png">
  <link rel="manifest" href="manifest.json">

  <!-- Prevent theme flash -->
  <script>
    (function(){
      var saved = localStorage.getItem('hms_theme');
      var pref = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      document.documentElement.setAttribute('data-theme', saved || pref);
    })();
  </script>

  <!-- Google Fonts: Plus Jakarta Sans, Inter & Manrope -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap 5.3 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <?php if ($loadFlatpickr): ?>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <?php endif; ?>

  <!-- foundryX Design System v3.0 -->
  <link rel="stylesheet" href="assets/css/hms-design.css?v=3.0">
</head>
<body>
