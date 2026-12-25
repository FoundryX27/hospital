<?php
require_once __DIR__ . '/include/bootstrap.php';

// Load real departments & doctor counts from DB
$departments = [];
$dRes = $con->query("SELECT spec, COUNT(*) AS doc_count FROM doctb WHERE spec IS NOT NULL AND spec <> '' GROUP BY spec ORDER BY doc_count DESC, spec ASC");
if ($dRes) {
    while ($r = $dRes->fetch_assoc()) {
        $departments[] = $r;
    }
}

// Load real doctors from DB
$doctors = [];
$docRes = $con->query("SELECT id, username, email, spec, docFees, qualifications, experience_years, availability FROM doctb ORDER BY username ASC");
if ($docRes) {
    while ($r = $docRes->fetch_assoc()) {
        $doctors[] = $r;
    }
}

$activeRole = current_role();
$portalUrl = $activeRole === 'admin' ? 'admin-panel1.php' : ($activeRole === 'doctor' ? 'doctor-panel.php' : ($activeRole === 'patient' ? 'admin-panel.php' : 'index1.php'));
$bookUrl = $activeRole === 'patient' ? 'admin-panel.php?view=book' : 'index1.php?tab=patient';

$pageTitle = 'Global Hospitals — Modern Healthcare Management Platform';
include __DIR__ . '/include/ui_head.php';
?>

<!-- Sticky Navigation -->
<nav class="hms-navbar navbar navbar-expand-lg">
  <div class="container">
    <a class="hms-brand" href="#home">
      <span class="hms-brand-mark"><i data-lucide="heart-pulse" class="icon-md"></i></span>
      <span>Global Hospitals</span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavCollapse" aria-label="Toggle navigation">
      <i data-lucide="menu" class="icon-lg"></i>
    </button>

    <div class="collapse navbar-collapse" id="mainNavCollapse">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
        <li class="nav-item"><a class="hms-nav-link nav-link active" href="#home">Home</a></li>
        <li class="nav-item"><a class="hms-nav-link nav-link" href="#about">About Us</a></li>
        <li class="nav-item"><a class="hms-nav-link nav-link" href="#departments">Departments</a></li>
        <li class="nav-item"><a class="hms-nav-link nav-link" href="#doctors">Doctors</a></li>
        <li class="nav-item"><a class="hms-nav-link nav-link" href="#how-it-works">Services</a></li>
        <li class="nav-item"><a class="hms-nav-link nav-link" href="#contact">Contact Us</a></li>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <button type="button" class="hms-icon-btn" data-theme-toggle aria-label="Toggle dark mode">
          <i data-lucide="moon" class="icon-sm"></i>
        </button>
        <?php if ($activeRole): ?>
          <a href="<?php echo e($portalUrl); ?>" class="btn-hms btn-hms-outline btn-hms-sm">
            <i data-lucide="layout-dashboard" class="icon-sm"></i>Dashboard
          </a>
        <?php else: ?>
          <a href="index1.php" class="btn-hms btn-hms-outline btn-hms-sm">Login</a>
        <?php endif; ?>
        <a href="<?php echo e($bookUrl); ?>" class="btn-hms btn-hms-primary btn-hms-sm">
          <i data-lucide="calendar-plus" class="icon-sm"></i>Book Appointment
        </a>
      </div>
    </div>
  </div>
</nav>

<!-- Hero Section -->
<section class="hms-hero" id="home">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="hms-hero-badge">
          <i data-lucide="shield-check" class="icon-sm"></i>
          Trusted Healthcare, Closer to You
        </span>
        <h1 class="hms-hero-title">
          Your Health.<br>
          <span style="color:var(--hms-primary);">Our Priority.</span>
        </h1>
        <p class="text-secondary fs-5 mb-4" style="max-width:520px;">
          Connect with doctors, book appointments and manage your healthcare journey from one convenient platform.
        </p>
        <div class="d-flex flex-wrap gap-3">
          <a href="<?php echo e($bookUrl); ?>" class="btn-hms btn-hms-primary btn-hms-lg">
            <i data-lucide="calendar-check" class="icon-md"></i>Book an Appointment
          </a>
          <a href="#doctors" class="btn-hms btn-hms-outline btn-hms-lg">
            <i data-lucide="stethoscope" class="icon-md"></i>Explore Doctors
          </a>
        </div>
        <div class="d-flex flex-wrap gap-4 mt-4 pt-2 text-secondary" style="font-size:0.86rem;">
          <span class="d-inline-flex align-items-center gap-2"><i data-lucide="check-circle-2" class="icon-sm text-success"></i>Online Slot Booking</span>
          <span class="d-inline-flex align-items-center gap-2"><i data-lucide="check-circle-2" class="icon-sm text-success"></i>Digital Prescriptions</span>
          <span class="d-inline-flex align-items-center gap-2"><i data-lucide="check-circle-2" class="icon-sm text-success"></i>Instant PDF Receipts</span>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="hms-hero-visual">
          <div class="hms-hero-img-frame">
            <img src="images/medical.jpg" alt="Global Hospitals medical care team">
          </div>

          <div class="hms-floating-card fc-1">
            <div class="hms-icon-box" style="background:var(--hms-teal-soft);color:var(--hms-teal);width:44px;height:44px;border-radius:12px;">
              <i data-lucide="calendar-clock" class="icon-md"></i>
            </div>
            <div>
              <div class="fw-bold" style="font-size:0.88rem;">Easy Scheduling</div>
              <div class="text-secondary" style="font-size:0.76rem;"><?php echo count($doctors); ?> Doctors &bull; <?php echo count($departments); ?> Departments</div>
            </div>
          </div>

          <div class="hms-floating-card fc-2">
            <div class="hms-icon-box" style="background:var(--hms-primary-soft);color:var(--hms-primary);width:42px;height:42px;border-radius:12px;">
              <i data-lucide="file-text" class="icon-md"></i>
            </div>
            <div>
              <div class="fw-bold" style="font-size:0.86rem;">Smart Records</div>
              <div class="text-secondary" style="font-size:0.74rem;">Prescriptions &amp; Receipts</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Quick Action Cards -->
<section class="py-5" style="margin-top:-1.5rem;position:relative;z-index:2;">
  <div class="container">
    <div class="row g-3">
      <?php
      $quickActions = [
        ['icon' => 'search', 'bg' => '#EFF6FF', 'color' => '#2563EB', 'title' => 'Find a Doctor', 'desc' => 'Browse specialists by department and consultation fee.', 'href' => '#doctors'],
        ['icon' => 'calendar-plus', 'bg' => '#ECFDF5', 'color' => '#0D9488', 'title' => 'Book Appointment', 'desc' => 'Pick your doctor, date and preferred time slot.', 'href' => $bookUrl],
        ['icon' => 'file-text', 'bg' => '#F3E8FF', 'color' => '#7C3AED', 'title' => 'View Prescriptions', 'desc' => 'Access consultation notes and downloadable PDFs.', 'href' => $activeRole === 'patient' ? 'admin-panel.php?view=prescriptions' : 'index1.php?tab=patient'],
        ['icon' => 'log-in', 'bg' => '#FEF3C7', 'color' => '#B45309', 'title' => 'Patient Login', 'desc' => 'Sign in to manage bookings, receipts & profile.', 'href' => 'index1.php?tab=patient'],
      ];
      foreach ($quickActions as $qa): ?>
      <div class="col-sm-6 col-lg-3">
        <a href="<?php echo e($qa['href']); ?>" class="hms-card hms-card-hover p-4 d-flex flex-column h-100">
          <div class="hms-icon-box mb-3" style="background:<?php echo $qa['bg']; ?>;color:<?php echo $qa['color']; ?>;">
            <i data-lucide="<?php echo $qa['icon']; ?>" class="icon-lg"></i>
          </div>
          <h3 class="h6 mb-1"><?php echo e($qa['title']); ?></h3>
          <p class="text-secondary small mb-3 flex-grow-1"><?php echo e($qa['desc']); ?></p>
          <span class="fw-semibold small d-inline-flex align-items-center gap-1" style="color:var(--hms-primary);">
            Continue <i data-lucide="arrow-right" class="icon-xs"></i>
          </span>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Medical Departments -->
<section class="hms-section hms-section-alt" id="departments">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <span class="hms-eyebrow">Specialities</span>
        <h2 class="h1 mb-1">Medical Departments</h2>
        <p class="text-secondary mb-0">Explore active hospital departments and connect with available physicians.</p>
      </div>
      <a href="#doctors" class="btn-hms btn-hms-outline btn-hms-sm">View All Doctors <i data-lucide="arrow-right" class="icon-xs"></i></a>
    </div>

    <div class="row g-3">
      <?php foreach ($departments as $dept):
        $meta = hms_dept_meta($dept['spec']);
      ?>
      <div class="col-sm-6 col-lg-3">
        <div class="hms-card hms-card-hover p-4 h-100 d-flex flex-column">
          <div class="hms-icon-box mb-3" style="background:<?php echo $meta['bg']; ?>;color:<?php echo $meta['color']; ?>;">
            <i data-lucide="<?php echo $meta['icon']; ?>" class="icon-lg"></i>
          </div>
          <h3 class="h6 mb-1"><?php echo e($dept['spec']); ?></h3>
          <p class="text-secondary small flex-grow-1 mb-3"><?php echo e($meta['desc']); ?></p>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top" style="border-color:var(--hms-border)!important;">
            <span class="hms-badge badge-neutral"><?php echo (int)$dept['doc_count']; ?> Doctor<?php echo (int)$dept['doc_count'] === 1 ? '' : 's'; ?></span>
            <button type="button" class="btn btn-link btn-sm p-0 fw-semibold text-decoration-none" style="color:var(--hms-primary);"
                    onclick="filterDoctorsBySpec(<?php echo json_encode($dept['spec']); ?>)">
              View Doctors
            </button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Our Doctors -->
<section class="hms-section" id="doctors">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <span class="hms-eyebrow">Our Medical Team</span>
        <h2 class="h1 mb-1">Meet Our Doctors</h2>
        <p class="text-secondary mb-0">Filter by specialization and book an appointment directly online.</p>
      </div>
      <div class="d-flex gap-2">
        <select id="doctorSpecFilter" class="form-select" style="min-width:200px;">
          <option value="">All Specializations</option>
          <?php foreach ($departments as $dept): ?>
            <option value="<?php echo e($dept['spec']); ?>"><?php echo e($dept['spec']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="row g-4" id="doctorsGrid">
      <?php foreach ($doctors as $doc):
        $meta = hms_dept_meta($doc['spec']);
      ?>
      <div class="col-sm-6 col-lg-3 doctor-card-col" data-spec="<?php echo e($doc['spec']); ?>">
        <div class="hms-card hms-card-hover p-4 h-100 d-flex flex-column">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="hms-avatar hms-avatar-lg" style="background:linear-gradient(135deg,<?php echo $meta['color']; ?>,#2563EB);">
              <?php echo e(hms_initials($doc['username'])); ?>
            </div>
            <div class="min-w-0">
              <h3 class="h6 mb-0 text-truncate">Dr. <?php echo e($doc['username']); ?></h3>
              <span class="hms-badge badge-primary mt-1"><?php echo e($doc['spec']); ?></span>
            </div>
          </div>

          <div class="small text-secondary mb-3 d-flex flex-column gap-1 flex-grow-1">
            <?php if (!empty($doc['qualifications'])): ?>
              <div class="d-flex align-items-center gap-2"><i data-lucide="graduation-cap" class="icon-xs"></i><?php echo e($doc['qualifications']); ?></div>
            <?php endif; ?>
            <?php if (!empty($doc['experience_years'])): ?>
              <div class="d-flex align-items-center gap-2"><i data-lucide="award" class="icon-xs"></i><?php echo (int)$doc['experience_years']; ?> years experience</div>
            <?php endif; ?>
            <div class="d-flex align-items-center gap-2"><i data-lucide="clock" class="icon-xs"></i><?php echo e($doc['availability'] ?: 'Mon - Sat'); ?></div>
            <div class="d-flex align-items-center gap-2 fw-semibold" style="color:var(--hms-text);">
              <i data-lucide="wallet" class="icon-xs"></i>Fee: <?php echo hms_currency($doc['docFees']); ?>
            </div>
          </div>

          <a href="<?php echo $activeRole === 'patient' ? 'admin-panel.php?view=book&doctor=' . urlencode($doc['username']) : 'index1.php?tab=patient'; ?>"
             class="btn-hms btn-hms-primary btn-hms-sm w-100">
            <i data-lucide="calendar-plus" class="icon-sm"></i>Book Appointment
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- How It Works -->
<section class="hms-section hms-section-alt" id="how-it-works">
  <div class="container">
    <div class="text-center max-w-600 mx-auto mb-5" style="max-width:620px;">
      <span class="hms-eyebrow">How It Works</span>
      <h2 class="h1 mb-2">Care in Four Simple Steps</h2>
      <p class="text-secondary">A seamless digital workflow built for patients, doctors, and hospital administrators.</p>
    </div>

    <div class="row g-4">
      <?php
      $steps = [
        ['num' => '01', 'icon' => 'user-plus', 'title' => 'Create Your Account', 'desc' => 'Register in minutes with our guided patient onboarding form.'],
        ['num' => '02', 'icon' => 'stethoscope', 'title' => 'Choose Your Doctor', 'desc' => 'Browse departments, review consultation fees, and pick a specialist.'],
        ['num' => '03', 'icon' => 'calendar-check', 'title' => 'Book Your Appointment', 'desc' => 'Select an available date and time slot with instant booking reference.'],
        ['num' => '04', 'icon' => 'clipboard-check', 'title' => 'Manage Your Healthcare', 'desc' => 'Track approvals, view prescriptions, and download PDF receipts anytime.'],
      ];
      foreach ($steps as $st): ?>
      <div class="col-sm-6 col-lg-3">
        <div class="hms-card p-4 h-100">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="hms-step-num"><?php echo $st['num']; ?></span>
            <i data-lucide="<?php echo $st['icon']; ?>" class="icon-lg text-secondary"></i>
          </div>
          <h3 class="h6 mb-2"><?php echo e($st['title']); ?></h3>
          <p class="text-secondary small mb-0"><?php echo e($st['desc']); ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Why Choose Us / About -->
<section class="hms-section" id="about">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <div class="rounded-4 overflow-hidden shadow-lg border" style="border-color:var(--hms-border)!important;">
          <img src="images/hsptl.jpg" alt="Global Hospitals Facility" class="w-100" style="aspect-ratio:16/10;object-fit:cover;">
        </div>
      </div>
      <div class="col-lg-6">
        <span class="hms-eyebrow">Why Choose Global Hospitals</span>
        <h2 class="h1 mb-3">Connected Healthcare Management Built for Reliability</h2>
        <p class="text-secondary mb-4">
          Our platform brings patients, doctors, and administrators onto a single secure workspace—eliminating paperwork delays and keeping every consultation organized.
        </p>
        <div class="row g-3">
          <?php
          $features = [
            ['icon' => 'shield-check', 'title' => 'Secure Access Control', 'desc' => 'Role-based dashboards with hashed passwords and CSRF protection.'],
            ['icon' => 'calendar-clock', 'title' => 'Conflict-Free Booking', 'desc' => 'Server-side slot checks prevent double-booking doctors.'],
            ['icon' => 'file-check', 'title' => 'Digital Prescriptions', 'desc' => 'Structured medicine schedules and downloadable PDF summaries.'],
            ['icon' => 'receipt', 'title' => 'Accurate Billing PDFs', 'desc' => 'Receipt generation tied strictly to each appointment ID.'],
          ];
          foreach ($features as $f): ?>
          <div class="col-sm-6">
            <div class="d-flex gap-3">
              <div class="hms-icon-box" style="width:42px;height:42px;border-radius:12px;background:var(--hms-primary-soft);color:var(--hms-primary);">
                <i data-lucide="<?php echo $f['icon']; ?>" class="icon-md"></i>
              </div>
              <div>
                <div class="fw-bold small mb-1"><?php echo e($f['title']); ?></div>
                <div class="text-secondary" style="font-size:0.8rem;"><?php echo e($f['desc']); ?></div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Contact Section -->
<section class="hms-section hms-section-alt" id="contact">
  <div class="container">
    <div class="row g-5 align-items-start">
      <div class="col-lg-5">
        <span class="hms-eyebrow">Contact Us</span>
        <h2 class="h1 mb-3">We Are Here to Help</h2>
        <p class="text-secondary mb-4">Have a question about appointments, departments, or patient support? Send us a message and our administration team will review it.</p>

        <div class="d-flex flex-column gap-3">
          <div class="hms-card p-3 d-flex align-items-center gap-3">
            <div class="hms-icon-box" style="width:44px;height:44px;background:var(--hms-primary-soft);color:var(--hms-primary);">
              <i data-lucide="map-pin" class="icon-md"></i>
            </div>
            <div>
              <div class="fw-semibold small">Hospital Desk</div>
              <div class="text-secondary small">Global Hospitals Main Campus</div>
            </div>
          </div>
          <div class="hms-card p-3 d-flex align-items-center gap-3">
            <div class="hms-icon-box" style="width:44px;height:44px;background:var(--hms-teal-soft);color:var(--hms-teal);">
              <i data-lucide="clock" class="icon-md"></i>
            </div>
            <div>
              <div class="fw-semibold small">Outpatient Hours</div>
              <div class="text-secondary small">Mon – Sat: 09:00 AM – 06:00 PM</div>
            </div>
          </div>
          <div class="hms-card p-3 d-flex align-items-center gap-3">
            <div class="hms-icon-box" style="width:44px;height:44px;background:var(--hms-purple-soft);color:var(--hms-purple);">
              <i data-lucide="mail" class="icon-md"></i>
            </div>
            <div>
              <div class="fw-semibold small">Support Email</div>
              <div class="text-secondary small">support@globalhospitals.local</div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="hms-card p-4 p-md-5">
          <h3 class="h5 mb-1">Send an Enquiry</h3>
          <p class="text-secondary small mb-4">Fields marked with * are required.</p>
          <form method="post" action="contact.php">
            <?php echo csrf_field(); ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Full Name *</label>
                <input type="text" name="txtName" class="form-control" placeholder="Enter your name" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email Address *</label>
                <input type="email" name="txtEmail" class="form-control" placeholder="you@example.com" required>
              </div>
              <div class="col-12">
                <label class="form-label">Phone Number *</label>
                <input type="tel" name="txtPhone" class="form-control" placeholder="10-digit mobile number" minlength="10" maxlength="15" required>
              </div>
              <div class="col-12">
                <label class="form-label">Message *</label>
                <textarea name="txtMsg" rows="4" class="form-control" placeholder="How can we assist you?" required></textarea>
              </div>
              <div class="col-12">
                <button type="submit" name="btnSubmit" class="btn-hms btn-hms-primary">
                  <i data-lucide="send" class="icon-sm"></i>Send Message
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Dark Navy Footer -->
<footer class="hms-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-2 text-white fw-bold fs-5 mb-3">
          <span class="hms-brand-mark"><i data-lucide="heart-pulse" class="icon-md"></i></span>
          Global Hospitals
        </div>
        <p class="small mb-0" style="color:#94A3B8;max-width:340px;">
          A modern healthcare management platform connecting patients, physicians, and administrators seamlessly.
        </p>
      </div>
      <div class="col-6 col-lg-2">
        <h6>Quick Links</h6>
        <a href="#home">Home</a>
        <a href="#about">About Us</a>
        <a href="#departments">Departments</a>
        <a href="#doctors">Doctors</a>
        <a href="#contact">Contact</a>
      </div>
      <div class="col-6 col-lg-3">
        <h6>Departments</h6>
        <?php foreach (array_slice($departments, 0, 5) as $d): ?>
          <a href="#doctors" onclick="filterDoctorsBySpec(<?php echo json_encode($d['spec']); ?>)"><?php echo e($d['spec']); ?></a>
        <?php endforeach; ?>
      </div>
      <div class="col-lg-3">
        <h6>Patient Services</h6>
        <a href="index1.php?tab=patient">Patient Login</a>
        <a href="register.php">Patient Registration</a>
        <a href="index1.php?tab=doctor">Doctor Portal</a>
        <a href="index1.php?tab=admin">Admin Console</a>
      </div>
    </div>

    <div class="hms-footer-divider d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="color:#94A3B8;">
      <span>&copy; <?php echo date('Y'); ?> Global Hospitals. All rights reserved. &bull; Powered by <a href="foundryx.php" class="d-inline p-0 fw-semibold text-white">foundry<span style="color:#00BFA5;">X</span></a></span>
      <span class="d-flex gap-3">
        <a href="#about" class="d-inline p-0">Privacy Policy</a>
        <a href="#about" class="d-inline p-0">Terms &amp; Conditions</a>
      </span>
    </div>
  </div>
</footer>

<script>
  function filterDoctorsBySpec(spec) {
    var select = document.getElementById('doctorSpecFilter');
    if (select) {
      select.value = spec;
      applyDoctorFilter();
    }
    var target = document.getElementById('doctors');
    if (target) target.scrollIntoView({ behavior: 'smooth' });
  }
  function applyDoctorFilter() {
    var val = (document.getElementById('doctorSpecFilter').value || '').toLowerCase();
    document.querySelectorAll('.doctor-card-col').forEach(function(col) {
      var spec = (col.getAttribute('data-spec') || '').toLowerCase();
      col.style.display = (!val || spec === val) ? '' : 'none';
    });
  }
  document.addEventListener('DOMContentLoaded', function() {
    var sel = document.getElementById('doctorSpecFilter');
    if (sel) sel.addEventListener('change', applyDoctorFilter);
  });
</script>

<?php include __DIR__ . '/include/ui_scripts.php'; ?>
