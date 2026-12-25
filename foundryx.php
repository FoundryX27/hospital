<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/saas_core.php';
hms_ensure_saas($con);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['demo_submit'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Please refresh and submit again.');
        header('Location: foundryx.php#demo');
        exit;
    }
    $hName = trim($_POST['hospital_name'] ?? '');
    $cName = trim($_POST['contact_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $plan = trim($_POST['plan_interest'] ?? 'Growth');
    $msg = trim($_POST['message'] ?? '');
    if ($hName !== '' && $cName !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $st = $con->prepare('INSERT INTO demo_enquiries (hospital_name, contact_name, email, phone, plan_interest, message) VALUES (?, ?, ?, ?, ?, ?)');
        $st->bind_param('ssssss', $hName, $cName, $email, $phone, $plan, $msg);
        $st->execute(); $st->close();
        set_flash('success', 'Demo Request Received', 'Our foundryX team will contact ' . $cName . ' shortly.');
    } else {
        set_flash('error', 'Incomplete Form', 'Please provide hospital name, contact name, and a valid email.');
    }
    header('Location: foundryx.php#demo');
    exit;
}

$plans = $con->query('SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY monthly_price ASC')->fetch_all(MYSQLI_ASSOC);
$addons = $con->query('SELECT * FROM subscription_addons WHERE is_active = 1 ORDER BY id ASC')->fetch_all(MYSQLI_ASSOC);
$setups = $con->query('SELECT * FROM implementation_services WHERE is_active = 1 ORDER BY one_time_price ASC')->fetch_all(MYSQLI_ASSOC);
$maintPlan = $con->query("SELECT * FROM maintenance_plans WHERE code='annual_standard' LIMIT 1")->fetch_assoc();
$maintMonthly = (float)($maintPlan['monthly_fee'] ?? 999);
$maintAnnual = (float)($maintPlan['annual_fee'] ?? 11988);
$maintServices = json_decode($maintPlan['services_json'] ?? '[]', true) ?: [];

$pageTitle = 'foundryX — Smarter Healthcare. Seamless Automation.';
include __DIR__ . '/include/ui_head.php';
?>

<!-- Floating Glassmorphic Navigation -->
<nav class="hms-navbar navbar navbar-expand-lg">
  <div class="container">
    <a class="hms-brand" href="#top">
      <img src="assets/brand/foundryx-mark.png" alt="foundryX" style="width:36px;height:36px;object-fit:contain;">
      <span style="font-weight:800;letter-spacing:-0.02em;">foundry<span style="color:#00BFA5;">X</span></span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#fxNav"><i data-lucide="menu" class="icon-lg"></i></button>
    <div class="collapse navbar-collapse" id="fxNav">
      <ul class="navbar-nav mx-auto gap-1">
        <li class="nav-item"><a class="hms-nav-link nav-link" href="#features">Features</a></li>
        <li class="nav-item"><a class="hms-nav-link nav-link" href="#demo-preview">Product Demo</a></li>
        <li class="nav-item"><a class="hms-nav-link nav-link" href="#automation">Automation</a></li>
        <li class="nav-item"><a class="hms-nav-link nav-link fw-semibold" href="#download-apps" style="color:var(--hms-primary);">Download Apps</a></li>
        <li class="nav-item"><a class="hms-nav-link nav-link" href="#pricing">Pricing</a></li>
        <li class="nav-item"><a class="hms-nav-link nav-link" href="#faq">FAQ</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <button type="button" class="hms-icon-btn" data-theme-toggle aria-label="Toggle dark mode"><i data-lucide="moon" class="icon-sm"></i></button>
        <a href="owner-login.php" class="btn-hms btn-hms-ghost btn-hms-sm">Owner</a>
        <a href="index1.php" class="btn-hms btn-hms-outline btn-hms-sm">Login</a>
        <a href="hospital-register.php" class="btn-hms btn-hms-primary btn-hms-sm">Get Started</a>
      </div>
    </div>
  </div>
</nav>

<!-- Hero Section -->
<section class="hms-hero" id="top">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="hms-hero-badge"><i data-lucide="sparkles" class="icon-sm"></i>Healthcare Automation Platform</span>
        <h1 class="hms-hero-title">
          The Future of<br>
          <span class="fx-gradient-text">Hospital Management</span><br>
          Starts Here.
        </h1>
        <p class="text-secondary fs-5 mb-4" style="max-width:520px;">
          Manage patients, appointments, doctors, billing, bulk imports and hospital operations through one connected, multi-tenant platform.
        </p>
        <div class="d-flex flex-wrap gap-3 mb-4">
          <a href="hospital-register.php" class="btn-hms btn-hms-primary btn-hms-lg"><i data-lucide="rocket" class="icon-md"></i>Get Started</a>
          <a href="#download-apps" class="btn-hms btn-hms-teal btn-hms-lg"><i data-lucide="download" class="icon-md"></i>Download Apps</a>
          <a href="#demo" class="btn-hms btn-hms-outline btn-hms-lg"><i data-lucide="calendar" class="icon-md"></i>Book a Demo</a>
        </div>
        <a href="#features" class="small fw-semibold d-inline-flex align-items-center gap-1" style="color:var(--hms-primary);">
          Explore Features <i data-lucide="arrow-down-right" class="icon-xs"></i>
        </a>
      </div>

      <div class="col-lg-6">
        <div class="fx-showcase-3d">
          <div class="fx-browser-bar">
            <span class="fx-dot" style="background:#EF4444;"></span>
            <span class="fx-dot" style="background:#F59E0B;"></span>
            <span class="fx-dot" style="background:#10B981;"></span>
            <span class="small text-secondary ms-2 fw-semibold">foundryX — Hospital Command Center (Demo Preview)</span>
          </div>
          <div class="p-4">
            <div class="row g-3 mb-3">
              <div class="col-4">
                <div class="p-3 rounded-3 border" style="background:var(--hms-primary-soft);border-color:var(--hms-border)!important;">
                  <div class="small text-secondary">Multi-Tenant</div>
                  <div class="fw-bold fs-5" style="font-family:var(--hms-font-num);color:var(--hms-primary);">Isolated</div>
                </div>
              </div>
              <div class="col-4">
                <div class="p-3 rounded-3 border" style="background:var(--hms-teal-soft);border-color:var(--hms-border)!important;">
                  <div class="small text-secondary">Billing PDF</div>
                  <div class="fw-bold fs-5" style="font-family:var(--hms-font-num);color:#0D9488;">QR Ready</div>
                </div>
              </div>
              <div class="col-4">
                <div class="p-3 rounded-3 border" style="background:var(--hms-purple-soft);border-color:var(--hms-border)!important;">
                  <div class="small text-secondary">Bulk Import</div>
                  <div class="fw-bold fs-5" style="font-family:var(--hms-font-num);color:#7C3AED;">10K Rows</div>
                </div>
              </div>
            </div>
            <div class="p-3 rounded-3 border mb-3" style="background:var(--hms-surface-alt);border-color:var(--hms-border)!important;">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-bold">Live Appointment Queue (Synthetic Preview)</span>
                <span class="hms-badge badge-success">Active</span>
              </div>
              <div class="d-flex justify-content-between small py-1 border-bottom" style="border-color:var(--hms-border)!important;">
                <span>Dr. Dinesh &bull; General</span><span class="hms-badge badge-warning">Pending Approval</span>
              </div>
              <div class="d-flex justify-content-between small py-1 border-bottom" style="border-color:var(--hms-border)!important;">
                <span>Dr. Ganesh &bull; Pediatrics</span><span class="hms-badge badge-success">Approved</span>
              </div>
              <div class="d-flex justify-content-between small pt-1">
                <span>Dr. Amit &bull; Cardiology</span><span class="hms-badge badge-teal">Completed</span>
              </div>
            </div>
            <div class="d-flex align-items-center justify-content-between small text-secondary">
              <span class="d-flex align-items-center gap-2"><i data-lucide="shield-check" class="icon-sm text-success"></i>Session-isolated tenants</span>
              <span class="d-flex align-items-center gap-2"><i data-lucide="zap" class="icon-sm text-primary"></i>Automation active</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Capabilities Strip -->
<section class="py-4 border-bottom" style="background:var(--hms-surface);border-color:var(--hms-border)!important;">
  <div class="container">
    <div class="row g-3 text-center text-secondary small fw-semibold">
      <?php
      $caps = [
        ['zap', 'Hospital Automation'],
        ['file-text', 'Digital Patient Records'],
        ['calendar-check', 'Smart Appointments'],
        ['wallet', 'Financial Management'],
        ['bar-chart-3', 'Real-time Analytics'],
        ['building-2', 'Multi-Hospital Ready'],
      ];
      foreach ($caps as [$ic, $lbl]): ?>
      <div class="col-6 col-md-4 col-lg-2">
        <div class="d-inline-flex align-items-center gap-2"><i data-lucide="<?php echo $ic; ?>" class="icon-sm text-primary"></i><?php echo $lbl; ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Asymmetric Bento Grid -->
<section class="hms-section" id="features">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:640px;">
      <span class="hms-eyebrow">Platform Architecture</span>
      <h2 class="h1 mb-2">Built for Modern Healthcare Teams</h2>
      <p class="text-secondary">Every operational workflow crafted with speed, clarity, and enterprise security.</p>
    </div>

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="fx-bento-card" style="background:linear-gradient(135deg,var(--hms-ice) 0%,var(--hms-surface) 100%);">
          <div class="hms-icon-box mb-3" style="background:var(--hms-primary-soft);color:var(--hms-primary);"><i data-lucide="calendar-check" class="icon-lg"></i></div>
          <h3 class="h4 mb-2">Smart Appointment Management</h3>
          <p class="text-secondary mb-3" style="max-width:520px;">Guided step-by-step booking wizard with Flatpickr date selection, time-slot conflict prevention, and real-time doctor approval workflows synced across portals.</p>
          <div class="d-flex flex-wrap gap-2 mt-auto">
            <span class="hms-badge badge-primary">Conflict-Free Slots</span>
            <span class="hms-badge badge-success">Doctor Approval</span>
            <span class="hms-badge badge-neutral">Instant Reference ID</span>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="fx-bento-card">
          <div class="hms-icon-box mb-3" style="background:var(--hms-teal-soft);color:var(--hms-teal);"><i data-lucide="receipt" class="icon-lg"></i></div>
          <h3 class="h5 mb-2">Automated TCPDF Billing</h3>
          <p class="text-secondary small mb-3">Branded A4 receipts &amp; pending invoices with crisp ₹ Unicode typography, Indian Rupees in words, and HMAC-signed QR verification.</p>
          <span class="hms-badge badge-teal mt-auto align-self-start">Zero Duplicate Receipts</span>
        </div>
      </div>
      <div class="col-md-4">
        <div class="fx-bento-card">
          <div class="hms-icon-box mb-3" style="background:var(--hms-purple-soft);color:#7C3AED;"><i data-lucide="upload-cloud" class="icon-lg"></i></div>
          <h3 class="h5 mb-2">Bulk Excel &amp; CSV Import</h3>
          <p class="text-secondary small mb-0">6-step wizard with drag-and-drop, auto column mapping, batch progress tracking, validation reports, and safe rollback.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="fx-bento-card">
          <div class="hms-icon-box mb-3" style="background:#FEF3C7;color:#D97706;"><i data-lucide="file-plus" class="icon-lg"></i></div>
          <h3 class="h5 mb-2">Digital Prescriptions</h3>
          <p class="text-secondary small mb-0">Structured medication rows, dosage, frequency, duration, allergies, diagnosis, and follow-up date linked to PDF downloads.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="fx-bento-card">
          <div class="hms-icon-box mb-3" style="background:var(--hms-primary-soft);color:var(--hms-primary);"><i data-lucide="bar-chart-3" class="icon-lg"></i></div>
          <h3 class="h5 mb-2">Real-Time Analytics</h3>
          <p class="text-secondary small mb-0">Live Chart.js insights for appointment trends, department distribution, doctor workload, and collected revenue.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Interactive Product Demo Tabs -->
<section class="hms-section hms-section-alt" id="demo-preview">
  <div class="container">
    <div class="text-center mx-auto mb-4" style="max-width:640px;">
      <span class="hms-eyebrow">Interactive Preview</span>
      <h2 class="h2 mb-2">Explore the foundryX Workspace</h2>
      <div class="d-flex flex-wrap justify-content-center gap-2 mt-3" id="demoTabs">
        <button type="button" class="btn-hms btn-hms-sm btn-hms-primary demo-tab" data-demo="overview">Overview</button>
        <button type="button" class="btn-hms btn-hms-sm btn-hms-outline demo-tab" data-demo="appointments">Appointments</button>
        <button type="button" class="btn-hms btn-hms-sm btn-hms-outline demo-tab" data-demo="billing">Billing &amp; PDF</button>
        <button type="button" class="btn-hms btn-hms-sm btn-hms-outline demo-tab" data-demo="import">Bulk Import</button>
      </div>
    </div>

    <div class="hms-card mx-auto overflow-hidden shadow-md" style="max-width:920px;">
      <div class="fx-browser-bar">
        <span class="fx-dot" style="background:#EF4444;"></span>
        <span class="fx-dot" style="background:#F59E0B;"></span>
        <span class="fx-dot" style="background:#10B981;"></span>
        <span class="small text-secondary ms-2" id="demoBarTitle">foundryX / Admin Overview</span>
      </div>
      <div class="p-4 p-md-5" id="demoPane">
        <div class="row g-3 text-center">
          <div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">Multi-Tenant</div><div class="hms-stat-val text-primary">2+</div></div></div>
          <div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">Import Limit</div><div class="hms-stat-val text-success">10K</div></div></div>
          <div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">PDF Security</div><div class="hms-stat-val" style="color:#7C3AED;">HMAC</div></div></div>
          <div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">Auth Hash</div><div class="hms-stat-val">Bcrypt</div></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Dark Midnight Navy Automation Pipeline -->
<section class="fx-dark-section" id="automation">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:680px;">
      <span class="badge rounded-pill px-3 py-2 mb-3" style="background:rgba(0,191,165,0.18);color:#2DD4BF;">Hospital Automation Engine</span>
      <h2 class="h1 mb-2">Put Your Hospital Operations on Autopilot.</h2>
      <p style="color:#CBD5E1;">Connect registration, scheduling, clinical notes, billing, and follow-ups in one continuous automated workflow.</p>
    </div>

    <div class="row g-3 justify-content-center">
      <?php
      $nodes = [
        ['user-plus', 'Patient Registration'],
        ['calendar-check', 'Appointment Booking'],
        ['check-circle-2', 'Doctor Confirmation'],
        ['bell', 'Reminder Alert'],
        ['stethoscope', 'Consultation'],
        ['credit-card', 'Payment'],
        ['receipt', 'Digital Receipt'],
        ['repeat', 'Follow-up Reminder'],
      ];
      foreach ($nodes as $i => [$ic, $lbl]): ?>
      <div class="col-6 col-md-3">
        <div class="fx-node h-100">
          <div class="small fw-bold mb-2" style="color:#2DD4BF;">0<?php echo $i + 1; ?></div>
          <i data-lucide="<?php echo $ic; ?>" class="icon-lg mb-2" style="color:#60A5FA;"></i>
          <div class="fw-semibold small text-white"><?php echo $lbl; ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Operational Hospital Automation Highlights -->
<section class="hms-section">
  <div class="container">
    <div class="hms-card p-4 p-md-5">
      <div class="row align-items-center g-4">
        <div class="col-lg-7">
          <span class="hms-badge badge-teal mb-2">Built-In Automation Suite</span>
          <h2 class="h2 mb-2">Automated Alerts &amp; Operational Workflows</h2>
          <p class="text-secondary mb-3">Keep patients informed and hospital teams aligned automatically—without manual follow-up overhead.</p>
          <div class="d-flex flex-wrap gap-2">
            <span class="hms-badge badge-primary">Appointment Reminders</span>
            <span class="hms-badge badge-teal">Email &amp; SMS Alerts</span>
            <span class="hms-badge badge-neutral">WhatsApp Updates</span>
            <span class="hms-badge badge-success">Payment &amp; Receipt Notices</span>
            <span class="hms-badge badge-warning">Follow-up Reminders</span>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="p-4 rounded-4 border d-flex flex-column gap-2" style="background:var(--hms-surface-alt);border-color:var(--hms-border)!important;">
            <div class="d-flex justify-content-between small"><span class="fw-semibold">Patient Welcome Alert</span><span class="text-success fw-bold">Active</span></div>
            <div class="d-flex justify-content-between small"><span class="fw-semibold">Appointment Confirmation</span><span class="text-success fw-bold">Active</span></div>
            <div class="d-flex justify-content-between small"><span class="fw-semibold">Outstanding Payment Reminder</span><span class="text-success fw-bold">Active</span></div>
            <div class="d-flex justify-content-between small"><span class="fw-semibold">Daily Summary &amp; Backup Check</span><span class="text-success fw-bold">Scheduled</span></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Download All Five PWA Applications Section -->
<section class="hms-section" id="download-apps" style="background:linear-gradient(155deg,#F0F7FF 0%,#F6F8FC 50%,#ECFDF5 100%);">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:720px;">
      <span class="hms-hero-badge mb-3"><i data-lucide="smartphone" class="icon-sm"></i>AVAILABLE ON YOUR DEVICES</span>
      <h2 class="h1 mb-2" style="font-size:clamp(2rem,4vw,2.9rem);">One Platform.<br><span class="fx-gradient-text">Three Powerful Apps.</span></h2>
      <p class="text-secondary fs-6 mb-3">Access your hospital services anytime, anywhere with dedicated applications for administrators, doctors and patients.</p>
      <div class="d-flex flex-wrap justify-content-center gap-3 small fw-semibold text-secondary">
        <span class="d-inline-flex align-items-center gap-1"><i data-lucide="smartphone" class="icon-xs text-primary"></i>Android</span>
        <span class="d-inline-flex align-items-center gap-1"><i data-lucide="apple" class="icon-xs text-primary"></i>iPhone &amp; iPad</span>
        <span class="d-inline-flex align-items-center gap-1"><i data-lucide="monitor" class="icon-xs text-primary"></i>Windows</span>
        <span class="d-inline-flex align-items-center gap-1"><i data-lucide="laptop" class="icon-xs text-primary"></i>macOS</span>
        <span class="d-inline-flex align-items-center gap-1"><i data-lucide="tablet" class="icon-xs text-primary"></i>Tablets</span>
      </div>
    </div>

    <?php
    $pwaCards = [
      [
        'id' => 'admin', 'name' => 'foundryX Admin', 'color' => '#155DFC', 'soft' => '#EEF2FF',
        'desc' => 'Manage your entire hospital from one powerful administration dashboard.',
        'features' => ['Patient management', 'Doctor and staff management', 'Appointments & scheduling', 'Billing & financial reports', 'Hospital analytics'],
        'installLabel' => 'Install Admin App', 'portalLabel' => 'Open Admin Portal', 'portalUrl' => 'admin-panel1.php', 'restricted' => false,
      ],
      [
        'id' => 'doctor', 'name' => 'foundryX Doctor', 'color' => '#00BFA5', 'soft' => '#ECFDF5',
        'desc' => 'Manage consultations and patient care directly from your device.',
        'features' => ['Daily appointments', 'Patient medical history', 'Digital prescriptions', 'Consultation management', 'Follow-up reminders'],
        'installLabel' => 'Install Doctor App', 'portalLabel' => 'Open Doctor Portal', 'portalUrl' => 'doctor-panel.php', 'restricted' => false,
      ],
      [
        'id' => 'patient', 'name' => 'foundryX Patient', 'color' => '#0284C7', 'soft' => '#E0F2FE',
        'desc' => 'Your healthcare services, conveniently available at your fingertips.',
        'features' => ['Book appointments', 'View prescriptions', 'Download approved reports', 'Access payment receipts', 'Appointment notifications'],
        'installLabel' => 'Install Patient App', 'portalLabel' => 'Open Patient Portal', 'portalUrl' => 'admin-panel.php', 'restricted' => false,
      ],
    ];
    ?>

    <!-- Symmetrical 3-Card Row (Admin, Doctor, Patient) -->
    <div class="row g-4 justify-content-center">
      <?php foreach ($pwaCards as $pc): ?>
      <div class="col-md-6 col-lg-4">
        <div class="hms-card hms-card-hover p-4 h-100 d-flex flex-column" style="border-radius:24px;">
          <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
            <div style="width:88px;height:88px;border-radius:22px;background:<?php echo $pc['soft']; ?>;display:flex;align-items:center;justify-content:center;box-shadow:0 10px 24px rgba(7,17,43,0.10);">
              <img src="/hms/assets/pwa/icons/<?php echo $pc['id']; ?>/icon-192.png"
                   alt="<?php echo e($pc['name']); ?>"
                   onerror="this.onerror=null;this.src='/hms/assets/branding/foundryx-icon.png';"
                   style="width:68px;height:68px;border-radius:16px;object-fit:contain;display:block;">
            </div>
            <?php if ($pc['restricted']): ?>
              <span class="hms-badge badge-danger"><i data-lucide="lock" class="icon-xs"></i>Restricted Access</span>
            <?php else: ?>
              <span class="hms-badge badge-neutral">PWA App</span>
            <?php endif; ?>
          </div>

          <h3 class="h5 fw-bold mb-1"><?php echo e($pc['name']); ?></h3>
          <p class="small text-secondary mb-3"><?php echo e($pc['desc']); ?></p>

          <ul class="list-unstyled small d-flex flex-column gap-2 flex-grow-1 mb-4">
            <?php foreach ($pc['features'] as $ft): ?>
              <li class="d-flex align-items-center gap-2"><i data-lucide="check" class="icon-xs" style="color:<?php echo $pc['color']; ?>;"></i><span><?php echo e($ft); ?></span></li>
            <?php endforeach; ?>
          </ul>

          <div class="d-grid gap-2">
            <a href="/hms/<?php echo $pc['id']; ?>/" class="btn-hms btn-hms-primary btn-hms-sm w-100" style="background:linear-gradient(135deg,<?php echo $pc['color']; ?>,#00BFA5);">
              <i data-lucide="download" class="icon-xs"></i><?php echo e($pc['installLabel']); ?>
            </a>
            <a href="<?php echo e($pc['portalUrl']); ?>" class="btn-hms btn-hms-outline btn-hms-sm w-100">
              <?php echo e($pc['portalLabel']); ?>
            </a>
            <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 mt-1 fw-semibold" style="color:<?php echo $pc['color']; ?>;"
                    onclick="openPwaQr('<?php echo $pc['id']; ?>', '<?php echo e($pc['name']); ?>')">
              <i data-lucide="qr-code" class="icon-xs me-1"></i>Scan to Install
            </button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Installation FAQ -->
    <div class="accordion mx-auto mt-5" id="pwaFaq" style="max-width:780px;">
      <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
        <h2 class="accordion-header"><button class="accordion-button collapsed fw-semibold small" data-bs-toggle="collapse" data-bs-target="#pf1">Can I install multiple foundryX applications without downloading an APK?</button></h2>
        <div id="pf1" class="accordion-collapse collapse" data-bs-parent="#pwaFaq"><div class="accordion-body small text-secondary">Yes! Each role app has its own unique manifest ID, start URL, scope, and icon. Install directly from Chrome, Edge, or Safari—no APK or app store required.</div></div>
      </div>
      <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
        <h2 class="accordion-header"><button class="accordion-button collapsed fw-semibold small" data-bs-toggle="collapse" data-bs-target="#pf2">Does the app work offline and protect patient privacy?</button></h2>
        <div id="pf2" class="accordion-collapse collapse" data-bs-parent="#pwaFaq"><div class="accordion-body small text-secondary">Static interface assets load offline with a branded offline screen. For security, confidential medical records, prescriptions, and financial data are strictly network-only and never cached on device storage.</div></div>
      </div>
    </div>
  </div>
</section>

<!-- QR Code Install Modal -->
<div class="modal fade" id="pwaQrModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-4">
      <div class="d-flex justify-content-end"><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <img id="qrAppIcon" src="/hms/assets/branding/foundryx-icon.png" alt="foundryX" style="width:64px;height:64px;border-radius:16px;margin:0 auto 10px;object-fit:contain;">
      <h5 class="h5 fw-bold mb-1" id="qrAppName">foundryX App</h5>
      <p class="small text-secondary mb-3">Open this link on your phone to install directly.</p>
      <div class="p-3 rounded-3 border bg-white d-inline-block mx-auto mb-3">
        <img id="qrImg" src="" alt="QR Code" style="width:180px;height:180px;">
      </div>
      <div class="small text-break text-secondary mb-3" id="qrUrlText"></div>
      <button type="button" class="btn-hms btn-hms-primary btn-hms-sm mx-auto" id="qrCopyBtn">Copy Install Link</button>
    </div>
  </div>
</div>

<!-- Floating Download Apps Pill (Bottom-Left so it never overlaps WhatsApp on Bottom-Right) -->
<a href="#download-apps" class="btn-hms btn-hms-primary btn-hms-sm shadow-lg" style="position:fixed;left:18px;bottom:22px;z-index:1029;border-radius:999px;">
  <i data-lucide="download" class="icon-xs"></i>Download Apps
</a>

<script>
function openPwaQr(role, name) {
  var installUrl = window.location.origin + '/hms/' + role + '/';
  document.getElementById('qrAppName').textContent = name;
  document.getElementById('qrAppIcon').src = '/hms/assets/pwa/icons/' + role + '/icon-192.png';
  document.getElementById('qrUrlText').textContent = installUrl;
  document.getElementById('qrImg').src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(installUrl);
  document.getElementById('qrCopyBtn').onclick = function() {
    navigator.clipboard.writeText(installUrl);
    this.textContent = 'Copied!';
    var b = this; setTimeout(function(){ b.textContent = 'Copy Install Link'; }, 1800);
  };
  new bootstrap.Modal(document.getElementById('pwaQrModal')).show();
}
</script>

<!-- Pricing Section (Exact v2 Pricing + Mandatory ₹999/mo Annual Maintenance) -->
<section class="hms-section hms-section-alt" id="pricing">
  <div class="container">
    <div class="text-center mx-auto mb-4" style="max-width:720px;">
      <span class="hms-eyebrow">Transparent Pricing</span>
      <h2 class="h1 mb-2">Simple Pricing for <span class="fx-gradient-text">Smarter Healthcare</span></h2>
      <p class="text-secondary mb-4">Choose the right healthcare automation plan for your clinic, hospital or growing healthcare organization.</p>

      <div class="d-inline-flex p-1 rounded-pill border bg-white shadow-xs" style="border-color:var(--hms-border)!important;">
        <button type="button" class="btn btn-sm rounded-pill px-4 fw-semibold billing-toggle active" data-cycle="monthly" style="background:var(--hms-primary);color:#fff;">Monthly</button>
        <button type="button" class="btn btn-sm rounded-pill px-4 fw-semibold billing-toggle" data-cycle="annual" style="color:var(--hms-text-secondary);">Annually (+ Maintenance)</button>
      </div>
      <div class="small text-secondary mt-2" id="billingNote">Monthly plans carry <strong>₹0</strong> additional maintenance charges.</div>
    </div>

    <div class="row g-4 mt-2">
      <?php
      foreach ($plans as $pl):
        $features = json_decode($pl['features_json'] ?? '[]', true) ?: [];
        $isRec = $pl['code'] === 'growth';
        $mPrice = (float)$pl['monthly_price'];
        $aBase = (float)$pl['annual_price'];
        $aTotal = $aBase + $maintAnnual;
        $storageGb = round(((int)$pl['storage_mb']) / 1024);
      ?>
      <div class="col-md-6 col-xl-3">
        <div class="hms-card p-4 h-100 d-flex flex-column <?php echo $isRec ? 'border-primary shadow-md' : ''; ?>"
             style="<?php echo $isRec ? 'background:linear-gradient(180deg,var(--hms-primary-soft) 0%,var(--hms-surface) 35%);border-width:2px!important;' : ''; ?>">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <div>
              <h2 class="h5 mb-0"><?php echo e($pl['name']); ?></h2>
              <div class="small text-secondary mt-1"><?php echo e($pl['tagline']); ?></div>
            </div>
            <?php if (!empty($pl['badge'])): ?>
              <span class="hms-badge <?php echo $isRec ? 'badge-primary' : 'badge-neutral'; ?>"><?php echo e($pl['badge']); ?></span>
            <?php endif; ?>
          </div>

          <div class="my-3 price-monthly">
            <span class="display-6 fw-bold" style="font-family:var(--hms-font-num);">₹<?php echo number_format($mPrice, 0); ?></span>
            <span class="text-secondary small">/month</span>
            <div class="small text-success fw-semibold mt-1">No extra maintenance charge</div>
          </div>

          <div class="my-3 price-annual d-none">
            <div class="fw-bold fs-4" style="font-family:var(--hms-font-num);">₹<?php echo number_format($aBase, 0); ?><span class="fs-6 text-secondary fw-normal"> / year</span></div>
            <div class="small text-secondary mt-1 d-flex align-items-center gap-1">
              + ₹<?php echo number_format($maintMonthly, 0); ?>/month maintenance
              <button type="button" class="btn btn-link p-0 text-primary" data-bs-toggle="modal" data-bs-target="#maintModal" title="What is included?">
                <i data-lucide="info" class="icon-xs"></i>
              </button>
            </div>
            <div class="small text-secondary">Annual Maintenance: <strong>₹<?php echo number_format($maintAnnual, 0); ?></strong></div>
            <div class="mt-2 p-2 rounded-3" style="background:var(--hms-navy);color:#fff;">
              <div style="font-size:0.68rem;letter-spacing:.06em;color:#CBD5E1;">TOTAL ANNUAL COST</div>
              <div class="fw-bold fs-5" style="font-family:var(--hms-font-num);">₹<?php echo number_format($aTotal, 0); ?></div>
            </div>
          </div>

          <div class="p-2 px-3 rounded-3 small mb-3" style="background:var(--hms-surface-alt);">
            <div><strong><?php echo (int)$pl['doctor_limit']; ?></strong> doctors &bull; <strong><?php echo (int)$pl['staff_limit']; ?></strong> staff</div>
            <div><?php echo (int)$pl['bed_limit'] > 0 ? '<strong>' . (int)$pl['bed_limit'] . '</strong> beds &bull; ' : ''; ?><strong><?php echo (int)$pl['branch_limit']; ?></strong> branch<?php echo (int)$pl['branch_limit'] > 1 ? 'es' : ''; ?> &bull; <strong><?php echo $storageGb; ?> GB</strong></div>
          </div>

          <ul class="list-unstyled small d-flex flex-column gap-2 flex-grow-1 mb-4">
            <?php foreach ($features as $ft): ?>
              <li class="d-flex align-items-start gap-2"><i data-lucide="check-circle-2" class="icon-xs text-success mt-1"></i><span><?php echo e($ft); ?></span></li>
            <?php endforeach; ?>
          </ul>

          <a href="hospital-register.php?plan=<?php echo e($pl['code']); ?>&cycle=monthly"
             class="btn-hms <?php echo $isRec ? 'btn-hms-primary' : 'btn-hms-outline'; ?> w-100 plan-cta"
             data-base-href="hospital-register.php?plan=<?php echo e($pl['code']); ?>">
            <?php echo $pl['code'] === 'starter' ? 'Get Started' : 'Choose ' . e($pl['name']); ?>
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center small text-secondary mt-3">
      All prices exclude optional add-ons, one-time implementation services, and applicable taxes.
      <button type="button" class="btn btn-link btn-sm p-0 fw-semibold" data-bs-toggle="modal" data-bs-target="#maintModal">View Maintenance Services</button>
    </div>
  </div>
</section>

<!-- Interactive Calculator -->
<section class="hms-section" id="calculator">
  <div class="container">
    <div class="text-center mb-4">
      <span class="hms-eyebrow">Interactive Estimator</span>
      <h2 class="h2 mb-1">Find the Right Plan for Your Hospital</h2>
    </div>
    <div class="hms-card p-4 p-md-5 mx-auto" style="max-width:920px;">
      <div class="row g-4 align-items-center">
        <div class="col-md-7">
          <div class="row g-3">
            <div class="col-6"><label class="form-label small">Doctors</label><input type="number" id="calcDocs" class="form-control" value="10" min="1" max="500"></div>
            <div class="col-6"><label class="form-label small">Staff Accounts</label><input type="number" id="calcStaff" class="form-control" value="20" min="1" max="1000"></div>
            <div class="col-6"><label class="form-label small">Hospital Beds</label><input type="number" id="calcBeds" class="form-control" value="15" min="0" max="500"></div>
            <div class="col-6"><label class="form-label small">Branches</label><input type="number" id="calcBranches" class="form-control" value="1" min="1" max="50"></div>
            <div class="col-md-6">
              <label class="form-label small">Billing Frequency</label>
              <select id="calcCycle" class="form-select">
                <option value="monthly">Monthly (No Maintenance)</option>
                <option value="annual" selected>Annual (+ ₹11,988 Maintenance)</option>
              </select>
            </div>
            <div class="col-md-6 d-flex align-items-end">
              <label class="form-check mb-2"><input type="checkbox" class="form-check-input" id="calcSetup"><span class="form-check-label small fw-semibold">Include One-Time Setup</span></label>
            </div>
          </div>
        </div>
        <div class="col-md-5">
          <div class="p-4 rounded-4 text-white" style="background:linear-gradient(145deg,#07112B,#155DFC);">
            <div class="small text-white-50">RECOMMENDED PLAN</div>
            <div class="h3 fw-bold mb-3" id="calcPlanName">Growth</div>
            <div class="small d-flex justify-content-between mb-1"><span>Base Subscription</span><strong id="calcBase">₹59,990</strong></div>
            <div class="small d-flex justify-content-between mb-1"><span>Maintenance Charge</span><strong id="calcMaint">₹11,988</strong></div>
            <div class="small d-flex justify-content-between mb-2"><span>One-Time Setup</span><strong id="calcSetupCost">₹0</strong></div>
            <div class="border-top border-white border-opacity-25 pt-2 d-flex justify-content-between align-items-baseline">
              <span class="small fw-semibold">ESTIMATED TOTAL</span>
              <span class="fs-4 fw-bold" style="font-family:var(--hms-font-num);" id="calcTotal">₹71,978</span>
            </div>
            <a href="hospital-register.php?plan=growth&cycle=annual" id="calcCta" class="btn btn-light btn-sm fw-bold w-100 mt-3 rounded-3">Choose Growth</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Final Gradient CTA Banner -->
<section class="hms-section pt-0">
  <div class="container">
    <div class="fx-cta-banner">
      <h2 class="h1 mb-2">Ready to Transform Your Hospital?</h2>
      <p class="mb-4 text-white-50 fs-5">Bring your hospital operations, patients and teams together with foundryX.</p>
      <div class="d-flex flex-wrap justify-content-center gap-3">
        <a href="hospital-register.php" class="btn btn-light btn-lg fw-bold rounded-3 px-4">Get Started</a>
        <a href="#demo" class="btn btn-outline-light btn-lg fw-bold rounded-3 px-4">Schedule a Demo</a>
      </div>
    </div>
  </div>
</section>

<!-- Premium Two-Column Demo, Quotation & Enquiry Section -->
<section class="hms-section hms-section-alt" id="demo">
  <div class="container">
    <div class="row g-4 align-items-stretch">
      <div class="col-lg-5">
        <div class="hms-card p-4 p-md-5 h-100 d-flex flex-column justify-content-between" style="background:linear-gradient(155deg,#07112B 0%,#153C85 100%);color:#fff;border:none;">
          <div>
            <div class="d-flex align-items-center gap-2 mb-4">
              <img src="assets/brand/foundryx-mark.png" alt="foundryX" style="width:36px;height:36px;object-fit:contain;">
              <span class="fw-bold fs-4">foundry<span style="color:#00BFA5;">X</span></span>
            </div>
            <h2 class="h2 text-white mb-2">Let's Transform Your Hospital Together</h2>
            <p class="small mb-4" style="color:#CBD5E1;">Book a personalized demonstration or request a custom quotation tailored to your healthcare organization.</p>

            <div class="d-flex flex-column gap-3 mb-4">
              <a href="mailto:foundryx27@gmail.com" class="p-3 rounded-3 d-flex align-items-center gap-3 text-white" style="background:rgba(255,255,255,0.08);">
                <i data-lucide="mail" class="icon-md" style="color:#2DD4BF;"></i>
                <div><div style="font-size:0.72rem;color:#CBD5E1;">Official Email</div><div class="fw-semibold small">foundryx27@gmail.com</div></div>
              </a>
              <a href="tel:+917676299021" class="p-3 rounded-3 d-flex align-items-center gap-3 text-white" style="background:rgba(255,255,255,0.08);">
                <i data-lucide="phone-call" class="icon-md" style="color:#60A5FA;"></i>
                <div><div style="font-size:0.72rem;color:#CBD5E1;">Phone / Sales</div><div class="fw-semibold small">+91 7676299021</div></div>
              </a>
              <a href="https://wa.me/917676299021?text=Hello%20foundryX%20Team%2C%0A%0AI%20am%20interested%20in%20your%20Hospital%20Automation%20and%20Management%20System.%20I%20would%20like%20to%20know%20more%20about%20your%20features%2C%20pricing%20and%20demo%20availability.%0A%0APlease%20share%20the%20details.%0A%0AThank%20you." target="_blank" rel="noopener" class="btn-hms btn-hms-teal w-100">
                <i data-lucide="message-circle" class="icon-sm"></i>Chat on WhatsApp
              </a>
            </div>
          </div>
          <div class="small" style="color:#94A3B8;">Smarter Healthcare. Seamless Automation.</div>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="hms-card p-4 p-md-5 h-100">
          <div id="fxEnquirySuccess" class="d-none text-center py-5">
            <div class="hms-icon-box mx-auto mb-3" style="width:68px;height:68px;border-radius:50%;background:var(--hms-success-soft);color:#059669;">
              <i data-lucide="check-circle-2" class="icon-xl"></i>
            </div>
            <h3 class="h4 mb-2">Thank You!</h3>
            <p class="text-secondary small mb-2">Your request has been received successfully. Our foundryX team will contact you shortly.</p>
            <div class="hms-badge badge-primary fs-6 mb-3" id="fxEnqRef">FX-ENQ-000001</div>
            <div class="small text-secondary mb-3" id="fxEnqMailNote"></div>
            <button type="button" class="btn-hms btn-hms-outline btn-hms-sm" onclick="location.reload()">Submit Another Enquiry</button>
          </div>

          <form method="post" action="enquiry-submit.php" id="fxEnquiryForm">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="response_mode" value="json">
            <input type="hidden" name="source_page" value="foundryx.php">
            <input type="text" name="website_url" class="d-none" tabindex="-1" autocomplete="off">

            <div class="row g-3">
              <div class="col-md-6"><label class="form-label">Hospital / Clinic Name *</label><input type="text" name="hospital_name" class="form-control" required></div>
              <div class="col-md-6"><label class="form-label">Contact Person *</label><input type="text" name="contact_person" class="form-control" required></div>
              <div class="col-md-6"><label class="form-label">Business Email *</label><input type="email" name="email" class="form-control" required></div>
              <div class="col-md-6"><label class="form-label">Phone Number *</label><input type="tel" name="phone" class="form-control" placeholder="+91 98XXXXXXXX" required></div>
              <div class="col-md-6"><label class="form-label">City</label><input type="text" name="city" class="form-control"></div>
              <div class="col-md-6"><label class="form-label">State</label><input type="text" name="state" class="form-control"></div>
              <div class="col-4"><label class="form-label small">Doctors</label><input type="number" name="doctor_count" class="form-control" min="0" placeholder="10"></div>
              <div class="col-4"><label class="form-label small">Beds</label><input type="number" name="bed_count" class="form-control" min="0" placeholder="20"></div>
              <div class="col-4"><label class="form-label small">Branches</label><input type="number" name="branch_count" class="form-control" min="1" value="1"></div>
              <div class="col-md-6">
                <label class="form-label">Enquiry Type *</label>
                <select name="enquiry_type" id="fxEnqType" class="form-select">
                  <option value="Book a Free Demo">Book a Free Demo</option>
                  <option value="Custom Quotation">Custom Quotation</option>
                  <option value="Enterprise Enquiry">Enterprise Enquiry</option>
                  <option value="Request a Callback">Request a Callback</option>
                  <option value="General Enquiry">General Enquiry</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Interested Plan</label>
                <select name="interested_plan" class="form-select">
                  <option>Starter</option><option selected>Growth</option><option>Professional</option>
                  <option>Enterprise</option><option>Custom Quotation</option><option>Need Assistance Choosing</option>
                </select>
              </div>
              <div class="col-md-6"><label class="form-label">Preferred Demo Date</label><input type="date" name="preferred_demo_date" class="form-control" min="<?php echo date('Y-m-d'); ?>"></div>
              <div class="col-md-6"><label class="form-label">Preferred Demo Time</label><input type="time" name="preferred_demo_time" class="form-control"></div>
              <div class="col-12"><label class="form-label">Additional Requirements</label><textarea name="notes" rows="2" class="form-control" placeholder="Tell us what you'd like to see. Do NOT enter confidential patient or medical information."></textarea></div>
              <div class="col-12">
                <label class="form-check small">
                  <input type="checkbox" class="form-check-input" name="consent" value="1" required>
                  <span class="form-check-label text-secondary">I agree to be contacted by foundryX regarding this enquiry. (Please do not include confidential patient data.)</span>
                </label>
              </div>
              <div class="col-12">
                <button type="submit" id="fxEnqSubmitBtn" class="btn-hms btn-hms-primary btn-hms-lg w-100">
                  <i data-lucide="send" class="icon-sm"></i><span id="fxEnqBtnLabel">Request Free Demo</span>
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Floating Contact Buttons -->
<div style="position:fixed;right:20px;bottom:22px;z-index:1030;display:flex;flex-direction:column;gap:10px;">
  <a href="https://wa.me/917676299021?text=Hello%20foundryX%20Team%2C%0A%0AI%20am%20interested%20in%20your%20Hospital%20Automation%20and%20Management%20System.%20I%20would%20like%20to%20know%20more%20about%20your%20features%2C%20pricing%20and%20demo%20availability.%0A%0APlease%20share%20the%20details.%0A%0AThank%20you." target="_blank" rel="noopener" title="Chat on WhatsApp" class="btn rounded-circle shadow-lg d-flex align-items-center justify-content-center" style="width:50px;height:50px;background:#25D366;color:#fff;"><i data-lucide="message-circle" class="icon-md"></i></a>
  <a href="tel:+917676299021" title="Call +91 7676299021" class="btn rounded-circle shadow-lg d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:#155DFC;color:#fff;"><i data-lucide="phone" class="icon-sm"></i></a>
  <a href="mailto:foundryx27@gmail.com" title="Email foundryx27@gmail.com" class="btn rounded-circle shadow-lg d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:#07112B;color:#fff;"><i data-lucide="mail" class="icon-sm"></i></a>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
  var typeSel = document.getElementById('fxEnqType');
  var lbl = document.getElementById('fxEnqBtnLabel');
  var map = {
    'Book a Free Demo': 'Request Free Demo',
    'Custom Quotation': 'Request Custom Quotation',
    'Enterprise Enquiry': 'Submit Enterprise Enquiry',
    'Request a Callback': 'Request a Callback',
    'General Enquiry': 'Send Business Enquiry'
  };
  if (typeSel) typeSel.addEventListener('change', function(){ lbl.textContent = map[typeSel.value] || 'Submit Enquiry'; });

  var form = document.getElementById('fxEnquiryForm');
  if (form) form.addEventListener('submit', async function(e){
    e.preventDefault();
    var btn = document.getElementById('fxEnqSubmitBtn');
    btn.disabled = true; lbl.textContent = 'Submitting...';
    try {
      var res = await fetch('enquiry-submit.php', { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      var data = await res.json();
      if (!data.ok) {
        if (window.Swal) Swal.fire('Check Form', data.message, 'warning');
        btn.disabled = false; lbl.textContent = map[typeSel.value] || 'Request Free Demo';
        return;
      }
      form.classList.add('d-none');
      document.getElementById('fxEnquirySuccess').classList.remove('d-none');
      document.getElementById('fxEnqRef').textContent = data.reference;
      document.getElementById('fxEnqMailNote').textContent = data.owner_email_status === 'sent'
        ? 'A confirmation email has been sent to your email address.'
        : 'Saved securely to our Sales & Enquiries dashboard (email queued for delivery).';
      if (window.hmsInitIcons) window.hmsInitIcons();
    } catch (err) {
      btn.disabled = false; lbl.textContent = 'Request Free Demo';
      if (window.Swal) Swal.fire('Error', 'Unable to submit right now. Please call +91 7676299021.', 'error');
    }
  });
});
</script>

<!-- Maintenance Services Modal -->
<div class="modal fade" id="maintModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title h6 mb-0">Annual Platform Maintenance — ₹999/mo (₹11,988/yr)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-secondary mb-3">Mandatory for annual subscription plans (₹0 on monthly plans). Covers:</p>
        <ul class="list-unstyled small d-flex flex-column gap-2 mb-3">
          <?php foreach ($maintServices as $ms): ?>
            <li class="d-flex align-items-center gap-2"><i data-lucide="check" class="icon-xs text-success"></i><?php echo e($ms); ?></li>
          <?php endforeach; ?>
        </ul>
        <div class="alert alert-light border small mb-0">Excludes third-party API usage (SMS, WhatsApp) and custom development requests.</div>
      </div>
    </div>
  </div>
</div>

<!-- Midnight Navy Footer -->
<footer class="hms-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-2 text-white fw-bold fs-5 mb-2">
          <img src="assets/brand/foundryx-mark.png" alt="foundryX" style="width:32px;height:32px;object-fit:contain;">
          <span>foundry<span style="color:#00BFA5;">X</span></span>
        </div>
        <p class="small mb-0" style="color:#94A3B8;max-width:300px;">Smarter Healthcare. Seamless Automation.</p>
      </div>
      <div class="col-6 col-lg-2"><h6>Product</h6><a href="#features">Features</a><a href="#automation">Automation</a><a href="#download-apps">Download Apps</a><a href="#pricing">Pricing</a></div>
      <div class="col-6 col-lg-3"><h6>Portals</h6><a href="index.php">Hospital Website</a><a href="index1.php">Staff &amp; Patient Login</a><a href="owner-login.php">Owner Console</a></div>
      <div class="col-lg-3"><h6>Get in Touch</h6><a href="mailto:foundryx27@gmail.com">foundryx27@gmail.com</a><a href="tel:+917676299021">+91 7676299021</a><a href="#demo">Book a Free Demo</a><a href="https://wa.me/917676299021" target="_blank" rel="noopener">Chat on WhatsApp</a></div>
    </div>
    <div class="hms-footer-divider d-flex flex-wrap justify-content-between small" style="color:#94A3B8;">
      <span>&copy; <?php echo date('Y'); ?> <strong>foundryX</strong>. All rights reserved.</span>
      <span>Smarter Healthcare. Seamless Automation.</span>
    </div>
  </div>
</footer>

<script>
(function(){
  // Interactive Product Demo Tabs
  var panes = {
    overview: ['foundryX / Admin Overview', '<div class="row g-3 text-center"><div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">Multi-Tenant</div><div class="hms-stat-val text-primary">2+</div></div></div><div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">Import Limit</div><div class="hms-stat-val text-success">10K</div></div></div><div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">PDF Security</div><div class="hms-stat-val" style="color:#7C3AED;">HMAC</div></div></div><div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">Auth Hash</div><div class="hms-stat-val">Bcrypt</div></div></div></div>'],
    appointments: ['foundryX / Smart Appointments', '<div class="small"><div class="d-flex justify-content-between py-2 border-bottom"><strong>Step 1 → Department Selection</strong><span class="hms-badge badge-primary">Active</span></div><div class="d-flex justify-content-between py-2 border-bottom"><strong>Step 2 → Doctor &amp; Fee Lookup</strong><span class="hms-badge badge-success">Server Verified</span></div><div class="d-flex justify-content-between py-2"><strong>Step 3 → Conflict-Free Date &amp; Time Slots</strong><span class="hms-badge badge-teal">Flatpickr Ready</span></div></div>'],
    billing: ['foundryX / Branded TCPDF Billing', '<div class="small"><div class="d-flex justify-content-between py-2 border-bottom"><strong>Paid Payment Receipt</strong><span class="hms-badge badge-success">PAYMENT RECEIPT</span></div><div class="d-flex justify-content-between py-2 border-bottom"><strong>Pending Consultation Invoice</strong><span class="hms-badge badge-warning">BALANCE DUE</span></div><div class="d-flex justify-content-between py-2"><strong>QR Authenticity Verification</strong><span class="hms-badge badge-primary">Zero PII in QR</span></div></div>'],
    import: ['foundryX / Bulk Import & Export Centre', '<div class="small"><div class="d-flex justify-content-between py-2 border-bottom"><strong>Supported Formats</strong><span class="hms-badge badge-primary">.XLSX &amp; .CSV</span></div><div class="d-flex justify-content-between py-2 border-bottom"><strong>Batch Engine</strong><span class="hms-badge badge-success">Transactional + Progress Bar</span></div><div class="d-flex justify-content-between py-2"><strong>Safety</strong><span class="hms-badge badge-teal">Rollback + Error CSV</span></div></div>']
  };
  document.querySelectorAll('.demo-tab').forEach(function(btn){
    btn.addEventListener('click', function(){
      var key = btn.getAttribute('data-demo');
      document.querySelectorAll('.demo-tab').forEach(function(b){ b.classList.remove('btn-hms-primary'); b.classList.add('btn-hms-outline'); });
      btn.classList.remove('btn-hms-outline'); btn.classList.add('btn-hms-primary');
      document.getElementById('demoBarTitle').textContent = panes[key][0];
      document.getElementById('demoPane').innerHTML = panes[key][1];
    });
  });

  // Billing Toggle
  document.querySelectorAll('.billing-toggle').forEach(function(btn){
    btn.addEventListener('click', function(){
      var cycle = btn.getAttribute('data-cycle');
      document.querySelectorAll('.billing-toggle').forEach(function(b){ b.style.background='transparent'; b.style.color='var(--hms-text-secondary)'; });
      btn.style.background='var(--hms-primary)'; btn.style.color='#fff';
      document.querySelectorAll('.price-monthly').forEach(function(el){ el.classList.toggle('d-none', cycle !== 'monthly'); });
      document.querySelectorAll('.price-annual').forEach(function(el){ el.classList.toggle('d-none', cycle !== 'annual'); });
      document.getElementById('billingNote').innerHTML = cycle === 'annual'
        ? 'Annual plans include mandatory <strong>₹999/month (₹11,988/year)</strong> maintenance. Complete annual cost is shown on each card.'
        : 'Monthly plans carry <strong>₹0</strong> additional maintenance charges.';
      document.querySelectorAll('.plan-cta').forEach(function(a){ a.href = a.getAttribute('data-base-href') + '&cycle=' + cycle; });
    });
  });

  // Calculator
  var catalog = [
    { code:'starter', name:'Starter', docs:5, staff:10, beds:0, branches:1, monthly:2999, annual:29990, setup:4999 },
    { code:'growth', name:'Growth', docs:15, staff:30, beds:20, branches:1, monthly:5999, annual:59990, setup:9999 },
    { code:'professional', name:'Professional', docs:40, staff:100, beds:50, branches:1, monthly:11999, annual:119990, setup:19999 },
    { code:'enterprise', name:'Enterprise', docs:100, staff:250, beds:100, branches:3, monthly:24999, annual:249990, setup:39999 }
  ];
  function fmt(n){ return '₹' + Number(n).toLocaleString('en-IN'); }
  function recalc(){
    var d=+document.getElementById('calcDocs').value||1, s=+document.getElementById('calcStaff').value||1, b=+document.getElementById('calcBeds').value||0, br=+document.getElementById('calcBranches').value||1;
    var cyc=document.getElementById('calcCycle').value, inc=document.getElementById('calcSetup').checked;
    var pick=catalog.find(function(p){ return d<=p.docs && s<=p.staff && b<=p.beds && br<=p.branches; });
    if(!pick){ document.getElementById('calcPlanName').textContent='Custom Quote'; document.getElementById('calcBase').textContent='Custom'; document.getElementById('calcMaint').textContent=cyc==='annual'?'₹11,988':'₹0'; document.getElementById('calcSetupCost').textContent='Custom'; document.getElementById('calcTotal').textContent='Contact Sales'; document.getElementById('calcCta').href='#demo'; return; }
    var base=cyc==='annual'?pick.annual:pick.monthly, maint=cyc==='annual'?11988:0, setup=inc?pick.setup:0;
    document.getElementById('calcPlanName').textContent=pick.name;
    document.getElementById('calcBase').textContent=fmt(base);
    document.getElementById('calcMaint').textContent=fmt(maint);
    document.getElementById('calcSetupCost').textContent=fmt(setup);
    document.getElementById('calcTotal').textContent=fmt(base+maint+setup);
    document.getElementById('calcCta').href='hospital-register.php?plan='+pick.code+'&cycle='+cyc;
    document.getElementById('calcCta').textContent='Choose '+pick.name;
  }
  ['calcDocs','calcStaff','calcBeds','calcBranches','calcCycle','calcSetup'].forEach(function(id){
    document.getElementById(id).addEventListener('input', recalc);
    document.getElementById(id).addEventListener('change', recalc);
  });
  recalc();
})();
</script>

<?php include __DIR__ . '/include/ui_scripts.php'; ?>
