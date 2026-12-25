<?php
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#155DFC">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="FX Patient">
  <title>foundryX Patient — Install & Launch</title>
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="apple-touch-icon" href="/hms/assets/pwa/icons/patient/apple-touch-icon.png">
  <link rel="icon" type="image/png" href="/hms/assets/branding/foundryx-icon.png">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/hms/assets/css/hms-design.css?v=3.0">
  <link rel="stylesheet" href="/hms/assets/pwa/pwa-styles.css?v=1.1">
  <style>
    .fx-install-shell {
      min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
      padding: 24px 16px;
      background:
        radial-gradient(520px circle at 20% 20%, rgba(21,93,252,0.10), transparent 60%),
        radial-gradient(480px circle at 85% 80%, rgba(0,191,165,0.12), transparent 60%),
        linear-gradient(155deg, #F0F7FF 0%, #ECFDF5 100%);
    }
    [data-theme="dark"] .fx-install-shell {
      background: linear-gradient(155deg, #07112B 0%, #0D1D3B 100%);
    }
    .fx-install-card {
      width: 100%; max-width: 460px;
      background: var(--hms-surface, #FFFFFF);
      border: 1px solid var(--hms-border, #E4E7EC);
      border-radius: 28px;
      padding: 40px 32px 32px;
      text-align: center;
      box-shadow: 0 24px 60px rgba(7,17,43,0.10), 0 4px 16px rgba(21,93,252,0.06);
      animation: fxCardIn 320ms cubic-bezier(0.22,1,0.36,1);
    }
    @keyframes fxCardIn { from { opacity:0; transform:translateY(12px) scale(0.98); } to { opacity:1; transform:none; } }
    .fx-logo-box {
      width: 110px; height: 110px;
      margin: 0 auto 22px;
      border-radius: 26px;
      background: #FFFFFF;
      display: flex; align-items: center; justify-content: center;
      border: 1px solid rgba(21,93,252,0.10);
      box-shadow: 0 14px 34px rgba(21,93,252,0.16), 0 0 0 6px rgba(0,191,165,0.08);
    }
    .fx-logo-box img {
      width: 84px; height: 84px;
      object-fit: contain;
      display: block;
    }
  </style>
</head>
<body>
  <div class="fx-install-shell">
    <div class="fx-install-card">
      <div class="fx-logo-box">
        <img src="/hms/assets/pwa/icons/patient/icon-192.png"
             alt="foundryX Patient"
             onerror="this.onerror=null;this.src='/hms/assets/branding/foundryx-icon.png';">
      </div>
      <h1 class="h3 fw-bold mb-2" style="letter-spacing:-0.03em;">foundry<span style="color:#00BFA5;">X</span> Patient</h1>
      <p class="text-secondary small mb-4 mx-auto" style="max-width:340px;">Book appointments, view prescriptions and download receipts.</p>

      <div class="d-grid gap-2 mb-3">
        <a href="../admin-panel.php" class="btn-hms btn-hms-primary btn-hms-lg w-100">Open Patient Portal</a>
        <button type="button" onclick="window.fxTriggerInstall_patient && window.fxTriggerInstall_patient()" class="btn-hms btn-hms-outline w-100">Install App on This Device</button>
      </div>

      <div class="mt-4 pt-3 border-top small text-secondary" style="border-color:var(--hms-border)!important;">
        <a href="/hms/download-app/" class="fw-semibold" style="color:var(--hms-primary);">All foundryX Apps</a>
        <span class="mx-2">|</span>
        <a href="/hms/foundryx.php">Home</a>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="/hms/assets/pwa/pwa-register.js?v=1.1"></script>
  <script src="/hms/assets/pwa/pwa-install.js?v=1.1"></script>
  <script src="/hms/assets/pwa/pwa-network.js?v=1.1"></script>
  <script>
    fxRegisterSW('/hms/patient/sw.js', '/hms/patient/');
    fxInitInstall({ role: 'patient', name: 'foundryX Patient', icon: '/hms/assets/pwa/icons/patient/icon-192.png' });
  </script>
</body>
</html>
