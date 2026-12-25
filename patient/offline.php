<?php header('Cache-Control: no-store'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Offline — foundryX Patient</title>
  <link rel="icon" type="image/png" href="/hms/assets/pwa/icons/patient/icon-192.png">
  <link rel="stylesheet" href="/hms/assets/css/hms-design.css?v=3.0">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-4" style="background:#F6F8FC;">
  <div class="hms-card p-5 text-center" style="max-width:440px;">
    <img src="/hms/assets/pwa/icons/patient/icon-192.png" alt="foundryX Patient" style="width:68px;height:68px;border-radius:16px;margin-bottom:16px;">
    <h1 class="h4 mb-2">You're Currently Offline</h1>
    <p class="text-secondary small mb-4">Please reconnect to the internet to securely access your hospital services. No confidential patient information is cached on this device.</p>
    <div class="d-flex justify-content-center gap-2">
      <button onclick="location.reload()" class="btn-hms btn-hms-primary btn-hms-sm">Retry Connection</button>
      <a href="/hms/foundryx.php" class="btn-hms btn-hms-outline btn-hms-sm">Return Home</a>
    </div>
  </div>
  <script>window.addEventListener('online', function(){ location.reload(); });</script>
</body>
</html>
