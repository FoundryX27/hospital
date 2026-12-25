<?php
require_once __DIR__ . '/include/bootstrap.php';

$tab = $_GET['tab'] ?? 'patient';
if (!in_array($tab, ['patient', 'doctor', 'admin'], true)) {
    $tab = 'patient';
}

$pageTitle = 'Sign In — Global Hospitals';
include __DIR__ . '/include/ui_head.php';
?>

<div class="hms-auth-wrap">
  <!-- Left Branding Panel -->
  <div class="hms-auth-left">
    <div>
      <a href="index.php" class="d-inline-flex align-items-center gap-2 text-white fw-bold fs-5">
        <span class="hms-brand-mark"><i data-lucide="heart-pulse" class="icon-md"></i></span>
        Global Hospitals
      </a>
    </div>

    <div class="my-auto py-5" style="position:relative;z-index:2;max-width:460px;">
      <span class="badge rounded-pill mb-3 px-3 py-2" style="background:rgba(255,255,255,0.14);color:#E0F2FE;font-weight:600;">
        Unified Healthcare Portal
      </span>
      <h1 class="display-6 fw-bold text-white mb-3">Welcome Back to Better Care</h1>
      <p style="color:#CBD5E1;" class="fs-6 mb-4">
        Sign in to book appointments, manage schedules, review digital prescriptions, and download hospital-branded receipts securely.
      </p>
      <div class="d-flex flex-column gap-3 small" style="color:#E2E8F0;">
        <div class="d-flex align-items-center gap-3">
          <i data-lucide="shield-check" class="icon-md" style="color:#38BDF8;"></i>
          Role-based access with encrypted password protection
        </div>
        <div class="d-flex align-items-center gap-3">
          <i data-lucide="calendar-check" class="icon-md" style="color:#2DD4BF;"></i>
          Real-time appointment approvals &amp; status updates
        </div>
        <div class="d-flex align-items-center gap-3">
          <i data-lucide="file-text" class="icon-md" style="color:#A78BFA;"></i>
          Instant TCPDF prescriptions &amp; payment receipts
        </div>
      </div>
    </div>

    <div class="small" style="color:#94A3B8;">
      &copy; <?php echo date('Y'); ?> Global Hospitals &bull; <a href="index.php" class="text-white text-decoration-underline">Back to Home</a>
    </div>
  </div>

  <!-- Right Auth Card -->
  <div class="hms-auth-right">
    <div class="hms-auth-card">
      <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
          <h2 class="h4 mb-1">Sign In</h2>
          <p class="text-secondary small mb-0">Select your account role to continue</p>
        </div>
        <button type="button" class="hms-icon-btn" data-theme-toggle aria-label="Toggle dark mode">
          <i data-lucide="moon" class="icon-sm"></i>
        </button>
      </div>

      <div class="hms-role-tabs" role="tablist">
        <button type="button" class="hms-role-tab <?php echo $tab === 'patient' ? 'active' : ''; ?>" data-auth-tab="patient">
          <i data-lucide="user" class="icon-sm"></i>Patient
        </button>
        <button type="button" class="hms-role-tab <?php echo $tab === 'doctor' ? 'active' : ''; ?>" data-auth-tab="doctor">
          <i data-lucide="stethoscope" class="icon-sm"></i>Doctor
        </button>
        <button type="button" class="hms-role-tab <?php echo $tab === 'admin' ? 'active' : ''; ?>" data-auth-tab="admin">
          <i data-lucide="shield" class="icon-sm"></i>Admin
        </button>
      </div>

      <!-- Patient Form -->
      <form method="post" action="func.php" id="form-patient" class="<?php echo $tab === 'patient' ? '' : 'd-none'; ?>">
        <?php echo csrf_field(); ?>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <div class="hms-input-group">
            <i data-lucide="mail" class="icon-sm hms-input-icon"></i>
            <input type="email" name="email" class="form-control" placeholder="patient@example.com" required>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label">Password</label>
          <div class="hms-input-group">
            <i data-lucide="lock" class="icon-sm hms-input-icon"></i>
            <input type="password" id="patPass" name="password2" class="form-control pe-5" placeholder="Enter your password" required>
            <button type="button" class="hms-toggle-pass" data-toggle-password="patPass" aria-label="Toggle password">
              <i data-lucide="eye" class="icon-sm"></i>
            </button>
          </div>
        </div>
        <button type="submit" name="patsub" class="btn-hms btn-hms-primary w-100 btn-hms-lg">
          <i data-lucide="log-in" class="icon-sm"></i>Sign In as Patient
        </button>
        <div class="text-center mt-4 small text-secondary">
          New patient? <a href="register.php" class="fw-semibold" style="color:var(--hms-primary);">Create an account</a>
        </div>
      </form>

      <!-- Doctor Form -->
      <form method="post" action="func1.php" id="form-doctor" class="<?php echo $tab === 'doctor' ? '' : 'd-none'; ?>">
        <?php echo csrf_field(); ?>
        <div class="mb-3">
          <label class="form-label">Doctor Username or Email</label>
          <div class="hms-input-group">
            <i data-lucide="user-check" class="icon-sm hms-input-icon"></i>
            <input type="text" name="username3" class="form-control" placeholder="e.g. Dinesh or dinesh@gmail.com" required>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label">Password</label>
          <div class="hms-input-group">
            <i data-lucide="lock" class="icon-sm hms-input-icon"></i>
            <input type="password" id="docPass" name="password3" class="form-control pe-5" placeholder="Enter your password" required>
            <button type="button" class="hms-toggle-pass" data-toggle-password="docPass" aria-label="Toggle password">
              <i data-lucide="eye" class="icon-sm"></i>
            </button>
          </div>
        </div>
        <button type="submit" name="docsub1" class="btn-hms btn-hms-teal w-100 btn-hms-lg">
          <i data-lucide="stethoscope" class="icon-sm"></i>Sign In as Doctor
        </button>
        <div class="text-center mt-4 small text-secondary">
          Doctor accounts are provisioned by Hospital Administration.
        </div>
      </form>

      <!-- Admin Form -->
      <form method="post" action="func3.php" id="form-admin" class="<?php echo $tab === 'admin' ? '' : 'd-none'; ?>">
        <?php echo csrf_field(); ?>
        <div class="mb-3">
          <label class="form-label">Administrator Username</label>
          <div class="hms-input-group">
            <i data-lucide="shield" class="icon-sm hms-input-icon"></i>
            <input type="text" name="username1" class="form-control" placeholder="admin" required>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label">Password</label>
          <div class="hms-input-group">
            <i data-lucide="lock" class="icon-sm hms-input-icon"></i>
            <input type="password" id="admPass" name="password2" class="form-control pe-5" placeholder="Enter admin password" required>
            <button type="button" class="hms-toggle-pass" data-toggle-password="admPass" aria-label="Toggle password">
              <i data-lucide="eye" class="icon-sm"></i>
            </button>
          </div>
        </div>
        <button type="submit" name="adsub" class="btn-hms btn-hms-primary w-100 btn-hms-lg" style="background:linear-gradient(135deg,#0F172A,#2563EB);">
          <i data-lucide="lock-open" class="icon-sm"></i>Sign In as Admin
        </button>
      </form>

      <div class="text-center mt-4 pt-3 border-top" style="border-color:var(--hms-border)!important;">
        <a href="index.php" class="small text-secondary d-inline-flex align-items-center gap-1">
          <i data-lucide="arrow-left" class="icon-xs"></i>Back to Homepage
        </a>
      </div>
    </div>
  </div>
</div>

<script>
  document.querySelectorAll('[data-auth-tab]').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var role = btn.getAttribute('data-auth-tab');
      document.querySelectorAll('[data-auth-tab]').forEach(function(b) { b.classList.remove('active'); });
      btn.classList.add('active');
      ['patient', 'doctor', 'admin'].forEach(function(r) {
        var f = document.getElementById('form-' + r);
        if (f) f.classList.toggle('d-none', r !== role);
      });
    });
  });
</script>

<?php include __DIR__ . '/include/ui_scripts.php'; ?>
