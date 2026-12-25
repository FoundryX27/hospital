<?php header('Cache-Control: no-store'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>foundryX Staff Portal</title>
  <link rel="icon" type="image/png" href="/hms/assets/branding/foundryx-icon.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/hms/assets/css/hms-design.css?v=3.0">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3" style="background:linear-gradient(155deg,#F0F7FF 0%,#ECFDF5 100%);">
  <div class="hms-card p-5 text-center" style="max-width:460px;border-radius:26px;">
    <img src="/hms/assets/branding/foundryx-icon.png" alt="foundryX" style="width:72px;height:72px;object-fit:contain;margin-bottom:16px;">
    <h1 class="h4 fw-bold mb-2">foundryX Staff Web Portal</h1>
    <p class="small text-secondary mb-4">The standalone Staff PWA has been retired. Please continue using the regular web portal below. If you previously installed it, remove it from your device home screen or browser app list.</p>
    <div class="d-grid gap-2">
      <a href="/hms/index1.php?tab=admin" class="btn-hms btn-hms-primary btn-hms-lg">Open Staff Web Portal</a>
      <a href="/hms/foundryx.php#download-apps" class="btn-hms btn-hms-outline">View Available Apps</a>
    </div>
  </div>
  <script>
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.getRegistrations().then(function(regs){
        regs.forEach(function(reg){ if (reg.scope.indexOf('/hms/staff/') !== -1) reg.unregister(); });
      });
    }
  </script>
</body>
</html>
