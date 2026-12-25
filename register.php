<?php
require_once __DIR__ . '/include/bootstrap.php';
$pageTitle = 'Create Patient Account — Global Hospitals';
include __DIR__ . '/include/ui_head.php';
?>

<div class="hms-auth-wrap">
  <div class="hms-auth-left">
    <div>
      <a href="index.php" class="d-inline-flex align-items-center gap-2 text-white fw-bold fs-5">
        <span class="hms-brand-mark"><i data-lucide="heart-pulse" class="icon-md"></i></span>
        Global Hospitals
      </a>
    </div>
    <div class="my-auto py-5" style="max-width:460px;">
      <span class="badge rounded-pill mb-3 px-3 py-2" style="background:rgba(255,255,255,0.14);color:#E0F2FE;font-weight:600;">
        Patient Onboarding
      </span>
      <h1 class="display-6 fw-bold text-white mb-3">Create Your Patient Account</h1>
      <p style="color:#CBD5E1;" class="fs-6">
        Complete four quick steps to start booking doctor appointments, tracking approvals, and accessing your digital medical prescriptions.
      </p>
    </div>
    <div class="small" style="color:#94A3B8;">
      Already registered? <a href="index1.php?tab=patient" class="text-white text-decoration-underline">Sign in here</a>
    </div>
  </div>

  <div class="hms-auth-right">
    <div class="hms-auth-card" style="max-width:540px;">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <h2 class="h4 mb-0">Patient Registration</h2>
          <p class="text-secondary small mb-0">Step-by-step secure signup</p>
        </div>
        <button type="button" class="hms-icon-btn" data-theme-toggle aria-label="Toggle dark mode">
          <i data-lucide="moon" class="icon-sm"></i>
        </button>
      </div>

      <!-- Progress Stepper -->
      <div class="hms-stepper">
        <div class="hms-step-item active" data-step-dot="1">
          <div class="hms-step-circle">1</div>
          <div class="hms-step-label">Personal</div>
        </div>
        <div class="hms-step-item" data-step-dot="2">
          <div class="hms-step-circle">2</div>
          <div class="hms-step-label">Contact</div>
        </div>
        <div class="hms-step-item" data-step-dot="3">
          <div class="hms-step-circle">3</div>
          <div class="hms-step-label">Security</div>
        </div>
        <div class="hms-step-item" data-step-dot="4">
          <div class="hms-step-circle">4</div>
          <div class="hms-step-label">Review</div>
        </div>
      </div>

      <form method="post" action="func2.php" id="regForm" novalidate>
        <?php echo csrf_field(); ?>

        <!-- Step 1: Personal -->
        <div class="reg-step" data-step="1">
          <div class="mb-3">
            <label class="form-label">First Name *</label>
            <input type="text" name="fname" id="regFname" class="form-control" placeholder="e.g. Aarav" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Last Name *</label>
            <input type="text" name="lname" id="regLname" class="form-control" placeholder="e.g. Sharma" required>
          </div>
          <div class="mb-4">
            <label class="form-label d-block">Gender *</label>
            <div class="d-flex gap-3">
              <label class="form-check form-check-inline px-3 py-2 border rounded-3 flex-fill text-center m-0" style="border-color:var(--hms-border)!important;cursor:pointer;">
                <input class="form-check-input me-1" type="radio" name="gender" value="Male" checked> Male
              </label>
              <label class="form-check form-check-inline px-3 py-2 border rounded-3 flex-fill text-center m-0" style="border-color:var(--hms-border)!important;cursor:pointer;">
                <input class="form-check-input me-1" type="radio" name="gender" value="Female"> Female
              </label>
              <label class="form-check form-check-inline px-3 py-2 border rounded-3 flex-fill text-center m-0" style="border-color:var(--hms-border)!important;cursor:pointer;">
                <input class="form-check-input me-1" type="radio" name="gender" value="Other"> Other
              </label>
            </div>
          </div>
        </div>

        <!-- Step 2: Contact -->
        <div class="reg-step d-none" data-step="2">
          <div class="mb-3">
            <label class="form-label">Email Address *</label>
            <div class="hms-input-group">
              <i data-lucide="mail" class="icon-sm hms-input-icon"></i>
              <input type="email" name="email" id="regEmail" class="form-control" placeholder="you@example.com" required>
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label">Contact Number *</label>
            <div class="hms-input-group">
              <i data-lucide="phone" class="icon-sm hms-input-icon"></i>
              <input type="tel" name="contact" id="regContact" class="form-control" placeholder="10-digit mobile number" minlength="10" maxlength="15" required>
            </div>
          </div>
        </div>

        <!-- Step 3: Security -->
        <div class="reg-step d-none" data-step="3">
          <div class="mb-3">
            <label class="form-label">Password *</label>
            <div class="hms-input-group">
              <i data-lucide="lock" class="icon-sm hms-input-icon"></i>
              <input type="password" name="password" id="regPass" class="form-control pe-5" placeholder="Minimum 6 characters" required>
              <button type="button" class="hms-toggle-pass" data-toggle-password="regPass">
                <i data-lucide="eye" class="icon-sm"></i>
              </button>
            </div>
            <div class="hms-pw-bar"><span id="pwBar"></span></div>
            <small id="pwLabel" class="text-secondary">Use at least 6 characters with letters &amp; numbers.</small>
          </div>
          <div class="mb-4">
            <label class="form-label">Confirm Password *</label>
            <div class="hms-input-group">
              <i data-lucide="lock" class="icon-sm hms-input-icon"></i>
              <input type="password" name="cpassword" id="regCpass" class="form-control pe-5" placeholder="Re-enter password" required>
              <button type="button" class="hms-toggle-pass" data-toggle-password="regCpass">
                <i data-lucide="eye" class="icon-sm"></i>
              </button>
            </div>
            <small id="pwMatch"></small>
          </div>
        </div>

        <!-- Step 4: Review -->
        <div class="reg-step d-none" data-step="4">
          <div class="p-3 rounded-4 border mb-4" style="background:var(--hms-surface-alt);border-color:var(--hms-border)!important;">
            <div class="fw-bold small text-uppercase text-secondary mb-3">Confirm Your Details</div>
            <div class="row g-2 small">
              <div class="col-5 text-secondary">Full Name</div><div class="col-7 fw-semibold" id="revName">—</div>
              <div class="col-5 text-secondary">Gender</div><div class="col-7 fw-semibold" id="revGender">—</div>
              <div class="col-5 text-secondary">Email Address</div><div class="col-7 fw-semibold text-break" id="revEmail">—</div>
              <div class="col-5 text-secondary">Phone Number</div><div class="col-7 fw-semibold" id="revContact">—</div>
            </div>
          </div>
        </div>

        <div id="regError" class="alert alert-danger py-2 px-3 small d-none mb-3"></div>

        <div class="d-flex justify-content-between gap-2">
          <button type="button" class="btn-hms btn-hms-outline d-none" id="btnPrev">
            <i data-lucide="arrow-left" class="icon-sm"></i>Back
          </button>
          <button type="button" class="btn-hms btn-hms-primary ms-auto" id="btnNext">
            Continue <i data-lucide="arrow-right" class="icon-sm"></i>
          </button>
          <button type="submit" name="patsub1" class="btn-hms btn-hms-teal ms-auto d-none" id="btnSubmit">
            <i data-lucide="check-circle" class="icon-sm"></i>Create Account
          </button>
        </div>
      </form>

      <div class="text-center mt-4 pt-3 border-top small text-secondary" style="border-color:var(--hms-border)!important;">
        Already have an account? <a href="index1.php?tab=patient" class="fw-semibold" style="color:var(--hms-primary);">Sign In</a>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  var step = 1, maxStep = 4;
  var errBox = document.getElementById('regError');

  function showErr(msg) {
    if (!msg) { errBox.classList.add('d-none'); return; }
    errBox.textContent = msg;
    errBox.classList.remove('d-none');
  }

  function renderStep() {
    document.querySelectorAll('.reg-step').forEach(function(el){
      el.classList.toggle('d-none', Number(el.getAttribute('data-step')) !== step);
    });
    document.querySelectorAll('[data-step-dot]').forEach(function(dot){
      var s = Number(dot.getAttribute('data-step-dot'));
      dot.classList.toggle('active', s === step);
      dot.classList.toggle('done', s < step);
    });
    document.getElementById('btnPrev').classList.toggle('d-none', step === 1);
    document.getElementById('btnNext').classList.toggle('d-none', step === maxStep);
    document.getElementById('btnSubmit').classList.toggle('d-none', step !== maxStep);

    if (step === 4) {
      document.getElementById('revName').textContent = document.getElementById('regFname').value.trim() + ' ' + document.getElementById('regLname').value.trim();
      var g = document.querySelector('input[name="gender"]:checked');
      document.getElementById('revGender').textContent = g ? g.value : 'Male';
      document.getElementById('revEmail').textContent = document.getElementById('regEmail').value.trim();
      document.getElementById('revContact').textContent = document.getElementById('regContact').value.trim();
    }
    showErr('');
  }

  function validateStep() {
    if (step === 1) {
      if (!document.getElementById('regFname').value.trim() || !document.getElementById('regLname').value.trim()) {
        showErr('Please enter both your first name and last name.'); return false;
      }
    } else if (step === 2) {
      var email = document.getElementById('regEmail').value.trim();
      var contact = document.getElementById('regContact').value.replace(/\D/g, '');
      if (!email || email.indexOf('@') === -1) { showErr('Please enter a valid email address.'); return false; }
      if (contact.length < 10) { showErr('Please enter a valid 10-digit phone number.'); return false; }
    } else if (step === 3) {
      var p1 = document.getElementById('regPass').value;
      var p2 = document.getElementById('regCpass').value;
      if (p1.length < 6) { showErr('Password must be at least 6 characters long.'); return false; }
      if (p1 !== p2) { showErr('Passwords do not match.'); return false; }
    }
    return true;
  }

  document.getElementById('btnNext').addEventListener('click', function(){
    if (validateStep() && step < maxStep) { step++; renderStep(); }
  });
  document.getElementById('btnPrev').addEventListener('click', function(){
    if (step > 1) { step--; renderStep(); }
  });

  // Password strength meter
  document.getElementById('regPass').addEventListener('input', function(e){
    var v = e.target.value, score = 0;
    if (v.length >= 6) score += 35;
    if (v.length >= 10) score += 20;
    if (/[0-9]/.test(v)) score += 20;
    if (/[A-Z]/.test(v) || /[^a-zA-Z0-9]/.test(v)) score += 25;
    var bar = document.getElementById('pwBar');
    bar.style.width = Math.min(score, 100) + '%';
    bar.style.background = score >= 75 ? '#15803D' : (score >= 45 ? '#B45309' : '#DC2626');
    document.getElementById('pwLabel').textContent = score >= 75 ? 'Strong password' : (score >= 45 ? 'Moderate password' : 'Weak password');
  });

  document.getElementById('regCpass').addEventListener('input', function(){
    var m = document.getElementById('pwMatch');
    var same = this.value === document.getElementById('regPass').value;
    m.textContent = this.value ? (same ? 'Passwords match' : 'Passwords do not match') : '';
    m.style.color = same ? '#15803D' : '#DC2626';
  });
})();
</script>

<?php include __DIR__ . '/include/ui_scripts.php'; ?>
