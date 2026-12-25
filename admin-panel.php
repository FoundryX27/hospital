<?php
require_once __DIR__ . '/include/bootstrap.php';
require_role('patient');

$pid = (int)$_SESSION['pid'];
$username = $_SESSION['username'] ?? ($_SESSION['fname'] . ' ' . $_SESSION['lname']);
$fname = $_SESSION['fname'] ?? '';
$lname = $_SESSION['lname'] ?? '';
$gender = $_SESSION['gender'] ?? '';
$email = $_SESSION['email'] ?? '';
$contact = $_SESSION['contact'] ?? '';

// Handle Patient Appointment Booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_submit'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Invalid request token.');
        header('Location: admin-panel.php?view=book');
        exit;
    }

    $doctor = trim($_POST['doctor'] ?? '');
    $appdate = trim($_POST['appdate'] ?? '');
    $apptime = trim($_POST['apptime'] ?? '');

    $today = date('Y-m-d');
    $nowTime = date('H:i:s');

    // Look up authoritative doctor fee and department from DB (never trust client fee)
    $dst = $con->prepare('SELECT username, spec, docFees FROM doctb WHERE username = ? LIMIT 1');
    $dst->bind_param('s', $doctor);
    $dst->execute();
    $docRow = $dst->get_result()->fetch_assoc();
    $dst->close();

    if (!$docRow) {
        set_flash('error', 'Invalid Doctor', 'Please select a valid doctor.');
        header('Location: admin-panel.php?view=book');
        exit;
    }

    $docFees = (int)$docRow['docFees'];
    $dept = $docRow['spec'];

    if (!$appdate || $appdate < $today || ($appdate === $today && $apptime <= $nowTime)) {
        set_flash('warning', 'Invalid Date or Time', 'Please select a date and time in the future.');
        header('Location: admin-panel.php?view=book');
        exit;
    }

    // Prevent double-booking active slots on the server
    $chk = $con->prepare("SELECT ID FROM appointmenttb WHERE LOWER(doctor) = LOWER(?) AND appdate = ? AND apptime = ? AND approval_status NOT IN ('Cancelled','Rejected') LIMIT 1");
    $chk->bind_param('sss', $doctor, $appdate, $apptime);
    $chk->execute();
    $chk->store_result();
    if ($chk->num_rows > 0) {
        $chk->close();
        set_flash('warning', 'Slot Unavailable', 'This time slot is already booked. Please choose another time.');
        header('Location: admin-panel.php?view=book');
        exit;
    }
    $chk->close();

    $ins = $con->prepare("INSERT INTO appointmenttb (pid, fname, lname, gender, email, contact, doctor, department, docFees, appdate, apptime, userStatus, doctorStatus, approval_status, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, 'Pending', 'Pending')");
    $ins->bind_param('isssssssiss', $pid, $fname, $lname, $gender, $email, $contact, $doctor, $dept, $docFees, $appdate, $apptime);
    if ($ins->execute()) {
        $newId = (int)$ins->insert_id;
        $ins->close();
        $rcpt = 'RCPT-' . str_pad((string)$newId, 6, '0', STR_PAD_LEFT);
        $upd = $con->prepare('UPDATE appointmenttb SET receipt_no = ? WHERE ID = ?');
        $upd->bind_param('si', $rcpt, $newId);
        $upd->execute();
        $upd->close();
        set_flash('success', 'Appointment Requested', 'Reference #' . $newId . ' created with status Pending doctor approval.');
        header('Location: admin-panel.php?view=confirmed&ref=' . $newId);
        exit;
    }
    $ins->close();
    set_flash('error', 'Booking Failed', 'Unable to book your appointment. Please try again.');
    header('Location: admin-panel.php?view=book');
    exit;
}

// Handle Patient Cancel Appointment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_app'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Invalid request token.');
        header('Location: admin-panel.php?view=history');
        exit;
    }
    $appId = (int)($_POST['app_id'] ?? 0);
    if ($appId > 0) {
        $stmt = $con->prepare("UPDATE appointmenttb SET userStatus = 0, approval_status = 'Cancelled' WHERE ID = ? AND pid = ?");
        $stmt->bind_param('ii', $appId, $pid);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Appointment Cancelled', 'Appointment #' . $appId . ' has been cancelled.');
    }
    header('Location: admin-panel.php?view=history');
    exit;
}

$view = $_GET['view'] ?? 'overview';
$validViews = ['overview', 'book', 'confirmed', 'history', 'prescriptions', 'payments', 'profile'];
if (!in_array($view, $validViews, true)) $view = 'overview';

// KPI counts
$kpi = ['upcoming' => 0, 'completed' => 0, 'prescriptions' => 0, 'paid' => 0];
$st = $con->prepare("SELECT
    SUM(CASE WHEN approval_status IN ('Pending','Approved') AND appdate >= CURDATE() THEN 1 ELSE 0 END) AS upcoming,
    SUM(CASE WHEN approval_status = 'Completed' THEN 1 ELSE 0 END) AS completed,
    COALESCE(SUM(CASE WHEN payment_status = 'Paid' THEN docFees ELSE 0 END), 0) AS paid
    FROM appointmenttb WHERE pid = ?");
$st->bind_param('i', $pid); $st->execute();
$kr = $st->get_result()->fetch_assoc(); $st->close();
if ($kr) {
    $kpi['upcoming'] = (int)($kr['upcoming'] ?? 0);
    $kpi['completed'] = (int)($kr['completed'] ?? 0);
    $kpi['paid'] = (float)($kr['paid'] ?? 0);
}
$ps = $con->prepare('SELECT COUNT(*) FROM prestb WHERE pid = ?');
$ps->bind_param('i', $pid); $ps->execute(); $ps->bind_result($kpi['prescriptions']); $ps->fetch(); $ps->close();

// Fetch doctors & departments for booking wizard
$doctors = [];
$specs = [];
$dr = $con->query('SELECT id, username, spec, docFees, qualifications, availability FROM doctb ORDER BY spec ASC, username ASC');
if ($dr) {
    while ($row = $dr->fetch_assoc()) {
        $doctors[] = $row;
        if (!in_array($row['spec'], $specs, true)) $specs[] = $row['spec'];
    }
}

$pageTitle = 'Patient Portal — Global Hospitals';
$loadFlatpickr = ($view === 'book');
include __DIR__ . '/include/ui_head.php';

hms_render_shell_start([
    'role' => 'patient',
    'userName' => $username,
    'userSub' => 'Patient #' . $pid,
    'pageHeading' => $view === 'overview' ? 'Patient Dashboard' : ucfirst($view === 'book' ? 'Book Appointment' : $view),
    'breadcrumb' => 'Patient Portal / ' . ucfirst($view),
    'activeKey' => $view === 'confirmed' ? 'book' : $view,
    'logoutUrl' => 'logout.php',
    'navGroups' => [
        'Care Portal' => [
            ['key' => 'overview', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => 'admin-panel.php?view=overview'],
            ['key' => 'book', 'label' => 'Book Appointment', 'icon' => 'calendar-plus', 'href' => 'admin-panel.php?view=book'],
            ['key' => 'history', 'label' => 'My Appointments', 'icon' => 'calendar-check', 'href' => 'admin-panel.php?view=history'],
        ],
        'Medical Records' => [
            ['key' => 'prescriptions', 'label' => 'Prescriptions', 'icon' => 'file-text', 'href' => 'admin-panel.php?view=prescriptions'],
            ['key' => 'payments', 'label' => 'Payments & Receipts', 'icon' => 'receipt', 'href' => 'admin-panel.php?view=payments'],
            ['key' => 'profile', 'label' => 'My Profile', 'icon' => 'user', 'href' => 'admin-panel.php?view=profile'],
        ],
    ],
]);
?>

<?php if ($view === 'overview'): ?>
  <div class="hms-welcome-banner mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div style="position:relative;z-index:1;">
      <div class="small text-white-50 mb-1"><?php echo date('l, d F Y'); ?></div>
      <h2 class="h3 mb-1">Hello, <?php echo e($fname); ?></h2>
      <p class="mb-0 text-white-50">Manage your appointments, prescriptions, and healthcare receipts easily.</p>
    </div>
    <a href="admin-panel.php?view=book" class="btn btn-light btn-sm fw-semibold rounded-3 px-4 py-2" style="position:relative;z-index:1;">
      <i data-lucide="calendar-plus" class="icon-sm me-1"></i>Book Appointment
    </a>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="hms-stat-card">
        <span class="hms-icon-box" style="width:40px;height:40px;background:#EFF6FF;color:#2563EB;"><i data-lucide="calendar-clock" class="icon-md"></i></span>
        <div class="hms-stat-val"><?php echo $kpi['upcoming']; ?></div>
        <div class="hms-stat-label">Upcoming Visits</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="hms-stat-card">
        <span class="hms-icon-box" style="width:40px;height:40px;background:#ECFDF5;color:#0D9488;"><i data-lucide="badge-check" class="icon-md"></i></span>
        <div class="hms-stat-val"><?php echo $kpi['completed']; ?></div>
        <div class="hms-stat-label">Completed Visits</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="hms-stat-card">
        <span class="hms-icon-box" style="width:40px;height:40px;background:#F3E8FF;color:#7C3AED;"><i data-lucide="file-text" class="icon-md"></i></span>
        <div class="hms-stat-val"><?php echo $kpi['prescriptions']; ?></div>
        <div class="hms-stat-label">Prescriptions</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="hms-stat-card">
        <span class="hms-icon-box" style="width:40px;height:40px;background:#DCFCE7;color:#15803D;"><i data-lucide="wallet" class="icon-md"></i></span>
        <div class="hms-stat-val">₹<?php echo number_format($kpi['paid'], 0); ?></div>
        <div class="hms-stat-label">Total Paid</div>
      </div>
    </div>
  </div>

  <?php
  $nextSt = $con->prepare("SELECT * FROM appointmenttb WHERE pid = ? AND approval_status IN ('Pending','Approved') ORDER BY appdate ASC, apptime ASC LIMIT 1");
  $nextSt->bind_param('i', $pid); $nextSt->execute();
  $nextApp = $nextSt->get_result()->fetch_assoc();
  $nextSt->close();
  ?>
  <div class="row g-4">
    <div class="col-lg-5">
      <div class="hms-card h-100">
        <div class="hms-card-header"><h3 class="h6 mb-0">Next Appointment</h3></div>
        <div class="hms-card-body">
          <?php if ($nextApp): ?>
            <div class="d-flex align-items-center gap-3 mb-3">
              <div class="hms-avatar hms-avatar-lg"><?php echo e(hms_initials($nextApp['doctor'])); ?></div>
              <div>
                <div class="fw-bold fs-6">Dr. <?php echo e($nextApp['doctor']); ?></div>
                <div class="small text-secondary"><?php echo e($nextApp['department'] ?: 'General'); ?></div>
                <div class="mt-1"><?php echo hms_status_badge(hms_app_status($nextApp)); ?></div>
              </div>
            </div>
            <div class="p-3 rounded-3 mb-3 small" style="background:var(--hms-surface-alt);">
              <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Date</span><span class="fw-semibold"><?php echo hms_format_date($nextApp['appdate']); ?></span></div>
              <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Time</span><span class="fw-semibold"><?php echo hms_format_time($nextApp['apptime']); ?></span></div>
              <div class="d-flex justify-content-between"><span class="text-secondary">Fee</span><span class="fw-semibold"><?php echo hms_currency($nextApp['docFees']); ?></span></div>
            </div>
            <div class="d-flex gap-2">
              <a href="receipt.php?ID=<?php echo (int)$nextApp['ID']; ?>" target="_blank" class="btn-hms btn-hms-outline btn-hms-sm flex-fill">Receipt PDF</a>
              <form method="post" id="cancelNext<?php echo (int)$nextApp['ID']; ?>" class="flex-fill">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="cancel_app" value="1">
                <input type="hidden" name="app_id" value="<?php echo (int)$nextApp['ID']; ?>">
                <button type="button" class="btn btn-outline-danger btn-sm w-100 rounded-3" data-form="cancelNext<?php echo (int)$nextApp['ID']; ?>" data-confirm="Cancel this appointment?">Cancel</button>
              </form>
            </div>
          <?php else: ?>
            <div class="text-center py-4 text-secondary">
              <i data-lucide="calendar-plus" class="icon-xl mb-2"></i>
              <p class="small mb-3">No upcoming appointments yet.</p>
              <a href="admin-panel.php?view=book" class="btn-hms btn-hms-primary btn-hms-sm">Book Now</a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="hms-card h-100">
        <div class="hms-card-header">
          <h3 class="h6 mb-0">Recent Consultation Timeline</h3>
          <a href="admin-panel.php?view=history" class="btn-hms btn-hms-outline btn-hms-sm">All Appointments</a>
        </div>
        <div class="hms-card-body">
          <div class="hms-timeline">
            <?php
            $hist = $con->prepare('SELECT * FROM appointmenttb WHERE pid = ? ORDER BY ID DESC LIMIT 4');
            $hist->bind_param('i', $pid); $hist->execute(); $hrs = $hist->get_result();
            if ($hrs->num_rows === 0): ?>
              <p class="text-secondary small mb-0">Your consultation history will appear here.</p>
            <?php endif;
            while ($h = $hrs->fetch_assoc()): ?>
              <div class="hms-timeline-item">
                <span class="hms-timeline-dot"></span>
                <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                  <div>
                    <div class="fw-semibold">Dr. <?php echo e($h['doctor']); ?> <span class="text-secondary fw-normal small">(<?php echo e($h['department'] ?: 'General'); ?>)</span></div>
                    <div class="small text-secondary"><?php echo hms_format_date($h['appdate']); ?> at <?php echo hms_format_time($h['apptime']); ?> &bull; <?php echo hms_currency($h['docFees']); ?></div>
                  </div>
                  <?php echo hms_status_badge(hms_app_status($h)); ?>
                </div>
              </div>
            <?php endwhile; $hist->close(); ?>
          </div>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($view === 'book'): ?>
  <div class="hms-card">
    <div class="hms-card-header">
      <div>
        <h3 class="h6 mb-0">Book a Doctor Appointment</h3>
        <div class="small text-secondary">Follow the steps below to request a consultation slot.</div>
      </div>
    </div>
    <div class="hms-card-body">
      <div class="hms-stepper mb-4">
        <div class="hms-step-item active" data-bdot="1"><div class="hms-step-circle">1</div><div class="hms-step-label">Department</div></div>
        <div class="hms-step-item" data-bdot="2"><div class="hms-step-circle">2</div><div class="hms-step-label">Doctor</div></div>
        <div class="hms-step-item" data-bdot="3"><div class="hms-step-circle">3</div><div class="hms-step-label">Date &amp; Time</div></div>
        <div class="hms-step-item" data-bdot="4"><div class="hms-step-circle">4</div><div class="hms-step-label">Confirm</div></div>
      </div>

      <form method="post" id="bookingForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="doctor" id="bookDoctorInput" required>
        <input type="hidden" name="appdate" id="bookDateInput" required>
        <input type="hidden" name="apptime" id="bookTimeInput" required>

        <!-- Step 1: Department -->
        <div class="book-step" data-bstep="1">
          <div class="row g-3">
            <?php foreach ($specs as $sp): $m = hms_dept_meta($sp); ?>
            <div class="col-6 col-md-4 col-lg-3">
              <button type="button" class="hms-card hms-card-hover p-3 w-100 text-start dept-pick" data-spec="<?php echo e($sp); ?>" style="cursor:pointer;">
                <div class="hms-icon-box mb-2" style="width:44px;height:44px;background:<?php echo $m['bg']; ?>;color:<?php echo $m['color']; ?>;">
                  <i data-lucide="<?php echo $m['icon']; ?>" class="icon-md"></i>
                </div>
                <div class="fw-bold small"><?php echo e($sp); ?></div>
              </button>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Step 2: Doctor -->
        <div class="book-step d-none" data-bstep="2">
          <div class="row g-3" id="docPickGrid">
            <?php foreach ($doctors as $d): ?>
            <div class="col-md-6 col-lg-4 doc-pick-col" data-spec="<?php echo e($d['spec']); ?>">
              <button type="button" class="hms-card hms-card-hover p-3 w-100 text-start doc-pick"
                      data-doctor="<?php echo e($d['username']); ?>"
                      data-spec="<?php echo e($d['spec']); ?>"
                      data-fee="<?php echo (int)$d['docFees']; ?>"
                      style="cursor:pointer;">
                <div class="d-flex align-items-center gap-3">
                  <div class="hms-avatar hms-avatar-md"><?php echo e(hms_initials($d['username'])); ?></div>
                  <div>
                    <div class="fw-bold">Dr. <?php echo e($d['username']); ?></div>
                    <div class="small text-secondary"><?php echo e($d['spec']); ?> &bull; <?php echo hms_currency($d['docFees']); ?></div>
                  </div>
                </div>
              </button>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Step 3: Date & Time -->
        <div class="book-step d-none" data-bstep="3">
          <div class="row g-4">
            <div class="col-md-5">
              <label class="form-label">Select Appointment Date</label>
              <input type="text" id="flatpickrDate" class="form-control" placeholder="Choose date" readonly>
            </div>
            <div class="col-md-7">
              <label class="form-label">Morning Slots</label>
              <div class="hms-slot-grid mb-3">
                <?php foreach (['09:00:00' => '09:00 AM', '10:00:00' => '10:00 AM', '11:00:00' => '11:00 AM', '12:00:00' => '12:00 PM'] as $val => $lbl): ?>
                  <button type="button" class="hms-slot-btn" data-time="<?php echo $val; ?>" data-label="<?php echo $lbl; ?>"><?php echo $lbl; ?></button>
                <?php endforeach; ?>
              </div>
              <label class="form-label">Afternoon / Evening Slots</label>
              <div class="hms-slot-grid">
                <?php foreach (['14:00:00' => '02:00 PM', '15:00:00' => '03:00 PM', '16:00:00' => '04:00 PM', '17:00:00' => '05:00 PM'] as $val => $lbl): ?>
                  <button type="button" class="hms-slot-btn" data-time="<?php echo $val; ?>" data-label="<?php echo $lbl; ?>"><?php echo $lbl; ?></button>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Step 4: Summary -->
        <div class="book-step d-none" data-bstep="4">
          <div class="p-4 rounded-4 border mx-auto" style="max-width:520px;background:var(--hms-surface-alt);border-color:var(--hms-border)!important;">
            <h4 class="h6 mb-3">Appointment Summary</h4>
            <div class="row g-2 small">
              <div class="col-5 text-secondary">Patient</div><div class="col-7 fw-semibold"><?php echo e($username); ?></div>
              <div class="col-5 text-secondary">Department</div><div class="col-7 fw-semibold" id="sumDept">—</div>
              <div class="col-5 text-secondary">Doctor</div><div class="col-7 fw-semibold" id="sumDoc">—</div>
              <div class="col-5 text-secondary">Date</div><div class="col-7 fw-semibold" id="sumDate">—</div>
              <div class="col-5 text-secondary">Time</div><div class="col-7 fw-semibold" id="sumTime">—</div>
              <div class="col-5 text-secondary">Consultation Fee</div><div class="col-7 fw-bold text-primary" id="sumFee">—</div>
              <div class="col-5 text-secondary">Initial Status</div><div class="col-7"><?php echo hms_status_badge('Pending'); ?></div>
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-between mt-4 pt-3 border-top" style="border-color:var(--hms-border)!important;">
          <button type="button" class="btn-hms btn-hms-outline d-none" id="bPrev"><i data-lucide="arrow-left" class="icon-sm"></i>Back</button>
          <button type="button" class="btn-hms btn-hms-primary ms-auto d-none" id="bNext">Continue <i data-lucide="arrow-right" class="icon-sm"></i></button>
          <button type="submit" name="app_submit" class="btn-hms btn-hms-teal ms-auto d-none" id="bSubmit"><i data-lucide="check-circle" class="icon-sm"></i>Confirm Appointment</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function(){
      var bStep = 1, selSpec = '', selDoc = '', selFee = 0, selDate = '', selTime = '', selTimeLabel = '';

      if (window.flatpickr) {
        flatpickr('#flatpickrDate', {
          minDate: 'today',
          dateFormat: 'Y-m-d',
          onChange: function(_, dateStr) {
            selDate = dateStr;
            document.getElementById('bookDateInput').value = dateStr;
            toggleNext();
          }
        });
      }

      function renderBStep() {
        document.querySelectorAll('.book-step').forEach(function(el){
          el.classList.toggle('d-none', Number(el.getAttribute('data-bstep')) !== bStep);
        });
        document.querySelectorAll('[data-bdot]').forEach(function(d){
          var n = Number(d.getAttribute('data-bdot'));
          d.classList.toggle('active', n === bStep);
          d.classList.toggle('done', n < bStep);
        });
        document.getElementById('bPrev').classList.toggle('d-none', bStep === 1);
        document.getElementById('bSubmit').classList.toggle('d-none', bStep !== 4);
        toggleNext();
        if (bStep === 4) {
          document.getElementById('sumDept').textContent = selSpec;
          document.getElementById('sumDoc').textContent = 'Dr. ' + selDoc;
          document.getElementById('sumDate').textContent = selDate;
          document.getElementById('sumTime').textContent = selTimeLabel;
          document.getElementById('sumFee').textContent = '₹' + selFee;
        }
      }

      function toggleNext() {
        var next = document.getElementById('bNext');
        var ok = (bStep === 1 && selSpec) || (bStep === 2 && selDoc) || (bStep === 3 && selDate && selTime);
        next.classList.toggle('d-none', bStep === 4 || !ok);
      }

      document.querySelectorAll('.dept-pick').forEach(function(btn){
        btn.addEventListener('click', function(){
          selSpec = btn.getAttribute('data-spec');
          document.querySelectorAll('.doc-pick-col').forEach(function(c){
            c.style.display = (c.getAttribute('data-spec') === selSpec) ? '' : 'none';
          });
          bStep = 2; renderBStep();
        });
      });

      document.querySelectorAll('.doc-pick').forEach(function(btn){
        btn.addEventListener('click', function(){
          selDoc = btn.getAttribute('data-doctor');
          selFee = btn.getAttribute('data-fee');
          selSpec = btn.getAttribute('data-spec');
          document.getElementById('bookDoctorInput').value = selDoc;
          bStep = 3; renderBStep();
        });
      });

      document.querySelectorAll('.hms-slot-btn').forEach(function(btn){
        btn.addEventListener('click', function(){
          document.querySelectorAll('.hms-slot-btn').forEach(function(b){ b.classList.remove('selected'); });
          btn.classList.add('selected');
          selTime = btn.getAttribute('data-time');
          selTimeLabel = btn.getAttribute('data-label');
          document.getElementById('bookTimeInput').value = selTime;
          toggleNext();
        });
      });

      document.getElementById('bNext').addEventListener('click', function(){ if (bStep < 4) { bStep++; renderBStep(); } });
      document.getElementById('bPrev').addEventListener('click', function(){ if (bStep > 1) { bStep--; renderBStep(); } });
    });
  </script>

<?php elseif ($view === 'confirmed'): ?>
  <?php $ref = (int)($_GET['ref'] ?? 0); ?>
  <div class="hms-card p-5 text-center mx-auto" style="max-width:520px;">
    <div class="hms-icon-box mx-auto mb-3" style="width:68px;height:68px;border-radius:50%;background:var(--hms-teal-soft);color:var(--hms-teal);">
      <i data-lucide="check-circle-2" class="icon-xl"></i>
    </div>
    <h2 class="h4 mb-2">Appointment Request Submitted</h2>
    <p class="text-secondary small mb-3">Your reference number is <strong>#<?php echo $ref; ?></strong>. Your appointment is currently <strong>Pending</strong> approval from the doctor.</p>
    <div class="d-flex justify-content-center gap-2">
      <a href="admin-panel.php?view=history" class="btn-hms btn-hms-primary btn-hms-sm">View Appointments</a>
      <a href="receipt.php?ID=<?php echo $ref; ?>" target="_blank" class="btn-hms btn-hms-outline btn-hms-sm">Download PDF</a>
    </div>
  </div>

<?php elseif ($view === 'history' || $view === 'payments'): ?>
  <div class="hms-card">
    <div class="hms-card-header">
      <h3 class="h6 mb-0"><?php echo $view === 'payments' ? 'Payments & Receipts' : 'My Appointment History'; ?></h3>
      <a href="admin-panel.php?view=book" class="btn-hms btn-hms-primary btn-hms-sm"><i data-lucide="plus" class="icon-xs"></i>New Booking</a>
    </div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>ID</th><th>Doctor</th><th>Date &amp; Time</th><th>Fee</th><th>Status</th><th>Payment</th><th>Actions</th></tr></thead>
        <tbody>
          <?php
          $st = $con->prepare('SELECT * FROM appointmenttb WHERE pid = ? ORDER BY ID DESC');
          $st->bind_param('i', $pid); $st->execute(); $rs = $st->get_result();
          while ($r = $rs->fetch_assoc()):
            $status = hms_app_status($r);
          ?>
          <tr>
            <td class="fw-semibold">#<?php echo (int)$r['ID']; ?><div class="small text-secondary"><?php echo e($r['receipt_no']); ?></div></td>
            <td>Dr. <?php echo e($r['doctor']); ?><div class="small text-secondary"><?php echo e($r['department'] ?: 'General'); ?></div></td>
            <td><?php echo hms_format_date($r['appdate']); ?><div class="small text-secondary"><?php echo hms_format_time($r['apptime']); ?></div></td>
            <td class="fw-semibold"><?php echo hms_currency($r['docFees']); ?></td>
            <td><?php echo hms_status_badge($status); ?></td>
            <td><?php echo hms_status_badge($r['payment_status'] ?: 'Pending'); ?></td>
            <td>
              <div class="d-flex gap-1">
                <a href="receipt.php?ID=<?php echo (int)$r['ID']; ?>" target="_blank" class="btn-hms btn-hms-outline btn-hms-sm"><i data-lucide="file-down" class="icon-xs"></i>PDF</a>
                <?php if (in_array($status, ['Pending', 'Approved'], true)): ?>
                  <form method="post" id="cApp<?php echo (int)$r['ID']; ?>" class="d-inline">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="cancel_app" value="1">
                    <input type="hidden" name="app_id" value="<?php echo (int)$r['ID']; ?>">
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-3" data-form="cApp<?php echo (int)$r['ID']; ?>" data-confirm="Cancel appointment #<?php echo (int)$r['ID']; ?>?"><i data-lucide="x" class="icon-xs"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endwhile; $st->close(); ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($view === 'prescriptions'): ?>
  <div class="hms-card">
    <div class="hms-card-header"><h3 class="h6 mb-0">My Prescriptions</h3></div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>App ID</th><th>Doctor</th><th>Date</th><th>Diagnosis</th><th>Allergies</th><th>Prescription</th><th>PDF</th></tr></thead>
        <tbody>
          <?php
          $st = $con->prepare('SELECT * FROM prestb WHERE pid = ? ORDER BY ID DESC');
          $st->bind_param('i', $pid); $st->execute(); $rs = $st->get_result();
          while ($r = $rs->fetch_assoc()):
          ?>
          <tr>
            <td class="fw-semibold">#<?php echo (int)$r['ID']; ?></td>
            <td>Dr. <?php echo e($r['doctor']); ?></td>
            <td><?php echo hms_format_date($r['appdate']); ?></td>
            <td><?php echo e($r['diagnosis'] ?: $r['disease']); ?></td>
            <td><?php echo e($r['allergy']); ?></td>
            <td style="max-width:260px;" class="small"><?php echo nl2br(e($r['prescription'])); ?></td>
            <td><a href="receipt.php?ID=<?php echo (int)$r['ID']; ?>" target="_blank" class="btn-hms btn-hms-outline btn-hms-sm"><i data-lucide="file-down" class="icon-xs"></i>PDF</a></td>
          </tr>
          <?php endwhile; $st->close(); ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($view === 'profile'): ?>
  <div class="hms-card" style="max-width:600px;">
    <div class="hms-card-header"><h3 class="h6 mb-0">Personal Profile</h3></div>
    <div class="hms-card-body">
      <div class="d-flex align-items-center gap-3 mb-4">
        <div class="hms-avatar hms-avatar-lg"><?php echo e(hms_initials($username)); ?></div>
        <div>
          <h4 class="h5 mb-0"><?php echo e($username); ?></h4>
          <span class="hms-badge badge-primary">Patient ID #<?php echo $pid; ?></span>
        </div>
      </div>
      <div class="row g-3 small">
        <div class="col-4 text-secondary">First Name</div><div class="col-8 fw-semibold"><?php echo e($fname); ?></div>
        <div class="col-4 text-secondary">Last Name</div><div class="col-8 fw-semibold"><?php echo e($lname); ?></div>
        <div class="col-4 text-secondary">Gender</div><div class="col-8 fw-semibold"><?php echo e($gender); ?></div>
        <div class="col-4 text-secondary">Email</div><div class="col-8 fw-semibold"><?php echo e($email); ?></div>
        <div class="col-4 text-secondary">Contact</div><div class="col-8 fw-semibold"><?php echo e($contact); ?></div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php
hms_render_shell_end();
?>
<!-- Mobile Patient Bottom Navigation -->
<nav class="fx-mobile-bottom-nav" aria-label="Patient navigation">
  <a href="admin-panel.php?view=overview" class="<?php echo $view === 'overview' ? 'active' : ''; ?>"><i data-lucide="home" class="icon-sm"></i>Home</a>
  <a href="admin-panel.php?view=history" class="<?php echo $view === 'history' ? 'active' : ''; ?>"><i data-lucide="calendar-check" class="icon-sm"></i>Visits</a>
  <a href="admin-panel.php?view=book" class="<?php echo $view === 'book' ? 'active' : ''; ?>"><i data-lucide="calendar-plus" class="icon-sm"></i>Book</a>
  <a href="admin-panel.php?view=payments" class="<?php echo $view === 'payments' ? 'active' : ''; ?>"><i data-lucide="receipt" class="icon-sm"></i>Payments</a>
  <a href="admin-panel.php?view=profile" class="<?php echo $view === 'profile' ? 'active' : ''; ?>"><i data-lucide="user" class="icon-sm"></i>Profile</a>
</nav>
<script>document.body.classList.add('has-mobile-nav');</script>
<?php
include __DIR__ . '/include/ui_scripts.php';
?>
