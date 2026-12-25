<?php
require_once dirname(__DIR__) . '/include/bootstrap.php';
$pageTitle = 'Download foundryX Apps — Your Hospital. Always Within Reach.';
$apps = [
    ['id' => 'admin', 'name' => 'foundryX Admin', 'desc' => 'Hospital administration, appointments, financial reports, staff & analytics.', 'features' => ['Live KPI dashboard & analytics', 'Bulk Excel/CSV import & export', 'Branded TCPDF billing & receipts']],
    ['id' => 'doctor', 'name' => 'foundryX Doctor', 'desc' => 'Daily consultations, digital prescriptions, patient history & schedules.', 'features' => ['Appointment approval workflow', 'Structured prescription editor', 'PDF prescription downloads']],
    ['id' => 'patient', 'name' => 'foundryX Patient', 'desc' => 'Book appointments, view prescriptions, access records & download invoices.', 'features' => ['4-step appointment booking', 'Mobile bottom navigation bar', 'Instant receipt downloads']],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#155DFC">
  <title><?php echo e($pageTitle); ?></title>
  <link rel="icon" type="image/png" href="/hms/assets/brand/foundryx-mark.png">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/hms/assets/css/hms-design.css?v=3.0">
</head>
<body>
<nav class="hms-navbar navbar navbar-expand-lg">
  <div class="container">
    <a class="hms-brand" href="/hms/foundryx.php">
      <img src="/hms/assets/brand/foundryx-mark.png" alt="foundryX" style="width:36px;height:36px;object-fit:contain;">
      <span>foundry<span style="color:#00BFA5;">X</span></span>
    </a>
    <div class="d-flex gap-2">
      <a href="/hms/foundryx.php" class="btn-hms btn-hms-outline btn-hms-sm">Website</a>
      <a href="/hms/index1.php" class="btn-hms btn-hms-primary btn-hms-sm">Sign In</a>
    </div>
  </div>
</nav>

<section class="hms-hero py-5">
  <div class="container text-center" style="max-width:760px;">
    <span class="hms-hero-badge mb-3">Progressive Web Apps</span>
    <h1 class="hms-hero-title mb-2" style="font-size:clamp(2rem,4vw,3.1rem);">Your Hospital. <span class="fx-gradient-text">Always Within Reach.</span></h1>
    <p class="text-secondary fs-6 mb-0">Install foundryX directly on Android, iPhone, iPad, Windows, or macOS—no app store required.</p>
  </div>
</section>

<section class="hms-section">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($apps as $a): ?>
      <div class="col-md-4">
        <div class="hms-card hms-card-hover p-4 h-100 d-flex flex-column text-center">
          <img src="/hms/assets/pwa/icons/<?php echo $a['id']; ?>/icon-192.png" alt="<?php echo e($a['name']); ?>"
               class="mx-auto mb-3" style="width:74px;height:74px;border-radius:18px;box-shadow:0 8px 20px rgba(7,17,43,0.12);">
          <h2 class="h5 mb-1"><?php echo e($a['name']); ?></h2>
          <p class="small text-secondary mb-3"><?php echo e($a['desc']); ?></p>
          <ul class="list-unstyled small text-start d-flex flex-column gap-1 flex-grow-1 mb-4">
            <?php foreach ($a['features'] as $f): ?>
              <li>&bull; <?php echo e($f); ?></li>
            <?php endforeach; ?>
          </ul>
          <a href="/hms/<?php echo $a['id']; ?>/" class="btn-hms btn-hms-primary btn-hms-sm w-100">Open &amp; Install App</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="row g-4 mt-4">
      <div class="col-md-4">
        <div class="hms-card p-4 h-100">
          <h3 class="h6 mb-2">Android (Chrome)</h3>
          <ol class="small text-secondary ps-3 mb-0">
            <li>Tap <strong>Open &amp; Install App</strong> above.</li>
            <li>Tap browser menu (<strong>⋮</strong>).</li>
            <li>Choose <strong>Install App</strong> or <strong>Add to Home Screen</strong>.</li>
          </ol>
        </div>
      </div>
      <div class="col-md-4">
        <div class="hms-card p-4 h-100">
          <h3 class="h6 mb-2">iPhone &amp; iPad (Safari)</h3>
          <ol class="small text-secondary ps-3 mb-0">
            <li>Open the app URL in <strong>Safari</strong>.</li>
            <li>Tap the <strong>Share</strong> button.</li>
            <li>Select <strong>Add to Home Screen</strong> &rarr; <strong>Add</strong>.</li>
          </ol>
        </div>
      </div>
      <div class="col-md-4">
        <div class="hms-card p-4 h-100">
          <h3 class="h6 mb-2">Desktop (Chrome / Edge)</h3>
          <ol class="small text-secondary ps-3 mb-0">
            <li>Open the role app page.</li>
            <li>Click the <strong>Install</strong> icon in the address bar.</li>
            <li>Confirm to launch in its own standalone window.</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
</section>

<footer class="hms-footer py-4">
  <div class="container text-center small" style="color:#94A3B8;">
    &copy; <?php echo date('Y'); ?> <strong>foundryX</strong> &bull; Smarter Healthcare. Seamless Automation. &bull; foundryx27@gmail.com
  </div>
</footer>
</body>
</html>
