<?php
require_once __DIR__ . '/include/bootstrap.php';
require_role('admin');

// Handle POST Actions (Add Doctor, Delete Doctor, Update Appointment/Payment)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Invalid request token. Please try again.');
        header('Location: admin-panel1.php');
        exit;
    }

    if (isset($_POST['docsub'])) {
        $doctor = trim($_POST['doctor'] ?? '');
        $demail = strtolower(trim($_POST['demail'] ?? ''));
        $spec = trim($_POST['special'] ?? 'General');
        $docFees = (int)($_POST['docFees'] ?? 500);
        $dpass = (string)($_POST['dpassword'] ?? '');
        $cdpass = (string)($_POST['cdpassword'] ?? '');
        $qual = trim($_POST['qualifications'] ?? '');
        $exp = $_POST['experience_years'] !== '' ? (int)$_POST['experience_years'] : null;
        $avail = trim($_POST['availability'] ?? 'Mon - Sat, 09:00 AM - 05:00 PM');

        if ($doctor === '' || !filter_var($demail, FILTER_VALIDATE_EMAIL) || strlen($dpass) < 6) {
            set_flash('error', 'Invalid Input', 'Provide doctor name, valid email, and password (min 6 chars).');
        } elseif ($dpass !== $cdpass) {
            set_flash('error', 'Password Mismatch', 'Passwords do not match.');
        } else {
            $dup = $con->prepare('SELECT id FROM doctb WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $dup->bind_param('s', $demail);
            $dup->execute();
            $dup->store_result();
            if ($dup->num_rows > 0) {
                $dup->close();
                set_flash('warning', 'Duplicate Email', 'A doctor with this email already exists.');
            } else {
                $dup->close();
                $hash = password_hash($dpass, PASSWORD_DEFAULT);
                $stmt = $con->prepare('INSERT INTO doctb (username, password, email, spec, docFees, qualifications, experience_years, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('ssssisis', $doctor, $hash, $demail, $spec, $docFees, $qual, $exp, $avail);
                if ($stmt->execute()) {
                    set_flash('success', 'Doctor Added', 'Dr. ' . $doctor . ' has been added to ' . $spec . '.');
                } else {
                    set_flash('error', 'Error', 'Unable to add doctor.');
                }
                $stmt->close();
            }
        }
        header('Location: admin-panel1.php?view=doctors');
        exit;
    }

    if (isset($_POST['delete_doctor'])) {
        $did = (int)($_POST['doctor_id'] ?? 0);
        if ($did > 0) {
            $stmt = $con->prepare('DELETE FROM doctb WHERE id = ?');
            $stmt->bind_param('i', $did);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Doctor Removed', 'Doctor account has been removed.');
        }
        header('Location: admin-panel1.php?view=doctors');
        exit;
    }

    if (isset($_POST['update_payment'])) {
        $appId = (int)($_POST['app_id'] ?? 0);
        $pStatus = in_array($_POST['payment_status'] ?? '', ['Pending', 'Paid', 'Cancelled'], true) ? $_POST['payment_status'] : 'Paid';
        $pMethod = trim($_POST['payment_method'] ?? 'Cash');
        if ($appId > 0) {
            $stmt = $con->prepare('UPDATE appointmenttb SET payment_status = ?, payment_method = ?, payment_date = IF(?="Paid", NOW(), payment_date) WHERE ID = ?');
            $stmt->bind_param('sssi', $pStatus, $pMethod, $pStatus, $appId);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Payment Updated', 'Receipt payment status saved.');
        }
        header('Location: admin-panel1.php?view=appointments');
        exit;
    }
}

$view = $_GET['view'] ?? 'overview';
$validViews = ['overview', 'patients', 'doctors', 'appointments', 'prescriptions', 'enquiries', 'add-doctor'];
if (!in_array($view, $validViews, true)) $view = 'overview';

$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Aggregate Real KPI Metrics
$kpi = [
    'patients' => (int)($con->query('SELECT COUNT(*) FROM patreg')->fetch_row()[0] ?? 0),
    'doctors' => (int)($con->query('SELECT COUNT(*) FROM doctb')->fetch_row()[0] ?? 0),
    'today' => (int)($con->query('SELECT COUNT(*) FROM appointmenttb WHERE appdate = CURDATE()')->fetch_row()[0] ?? 0),
    'pending' => (int)($con->query("SELECT COUNT(*) FROM appointmenttb WHERE approval_status = 'Pending'")->fetch_row()[0] ?? 0),
    'completed' => (int)($con->query("SELECT COUNT(*) FROM appointmenttb WHERE approval_status = 'Completed'")->fetch_row()[0] ?? 0),
    'cancelled' => (int)($con->query("SELECT COUNT(*) FROM appointmenttb WHERE approval_status IN ('Cancelled','Rejected')")->fetch_row()[0] ?? 0),
    'revenue' => (float)($con->query("SELECT COALESCE(SUM(docFees),0) FROM appointmenttb WHERE payment_status = 'Paid'")->fetch_row()[0] ?? 0),
    'enquiries' => (int)($con->query('SELECT COUNT(*) FROM contact')->fetch_row()[0] ?? 0),
];

// Chart Data from real MySQL records
$deptLabels = []; $deptCounts = [];
$r = $con->query("SELECT COALESCE(NULLIF(department,''), 'General') AS dept, COUNT(*) AS cnt FROM appointmenttb GROUP BY dept ORDER BY cnt DESC LIMIT 6");
if ($r) while ($row = $r->fetch_assoc()) { $deptLabels[] = $row['dept']; $deptCounts[] = (int)$row['cnt']; }

$docLabels = []; $docCounts = [];
$r = $con->query("SELECT doctor, COUNT(*) AS cnt FROM appointmenttb GROUP BY doctor ORDER BY cnt DESC LIMIT 6");
if ($r) while ($row = $r->fetch_assoc()) { $docLabels[] = 'Dr. ' . $row['doctor']; $docCounts[] = (int)$row['cnt']; }

$statusLabels = []; $statusCounts = [];
$r = $con->query("SELECT approval_status, COUNT(*) AS cnt FROM appointmenttb GROUP BY approval_status");
if ($r) while ($row = $r->fetch_assoc()) { $statusLabels[] = $row['approval_status']; $statusCounts[] = (int)$row['cnt']; }

$trendLabels = []; $trendCounts = [];
$r = $con->query("SELECT DATE_FORMAT(appdate,'%b %Y') AS ym, COUNT(*) AS cnt FROM appointmenttb WHERE appdate <> '0000-00-00' GROUP BY DATE_FORMAT(appdate,'%Y-%m') ORDER BY MIN(appdate) ASC LIMIT 8");
if ($r) while ($row = $r->fetch_assoc()) { $trendLabels[] = $row['ym']; $trendCounts[] = (int)$row['cnt']; }

$pageTitle = 'Admin Console — Global Hospitals';
$loadCharts = ($view === 'overview');
include __DIR__ . '/include/ui_head.php';

hms_render_shell_start([
    'role' => 'admin',
    'userName' => $_SESSION['username'] ?? 'Administrator',
    'userSub' => 'Hospital Administrator',
    'pageHeading' => ucwords(str_replace('-', ' ', $view)),
    'breadcrumb' => 'Admin Console / ' . ucwords(str_replace('-', ' ', $view)),
    'activeKey' => $view,
    'logoutUrl' => 'logout1.php',
    'navGroups' => [
        'Overview' => [
            ['key' => 'overview', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => 'admin-panel1.php?view=overview'],
        ],
        'Hospital Operations' => [
            ['key' => 'appointments', 'label' => 'Appointments', 'icon' => 'calendar-check', 'href' => 'admin-panel1.php?view=appointments'],
            ['key' => 'patients', 'label' => 'Patients', 'icon' => 'users', 'href' => 'admin-panel1.php?view=patients'],
            ['key' => 'doctors', 'label' => 'Doctors', 'icon' => 'stethoscope', 'href' => 'admin-panel1.php?view=doctors'],
            ['key' => 'add-doctor', 'label' => 'Add Doctor', 'icon' => 'user-plus', 'href' => 'admin-panel1.php?view=add-doctor'],
        ],
        'Records & Support' => [
            ['key' => 'prescriptions', 'label' => 'Prescriptions', 'icon' => 'file-text', 'href' => 'admin-panel1.php?view=prescriptions'],
            ['key' => 'enquiries', 'label' => 'Enquiries', 'icon' => 'message-square', 'href' => 'admin-panel1.php?view=enquiries'],
        ],
        'Import & Export' => [
            ['key' => 'ie-dashboard', 'label' => 'Import Dashboard', 'icon' => 'layout-grid', 'href' => 'import-export.php?tab=dashboard'],
            ['key' => 'ie-import', 'label' => 'Bulk Import Wizard', 'icon' => 'upload-cloud', 'href' => 'import-export.php?tab=import'],
            ['key' => 'ie-export', 'label' => 'Export Data', 'icon' => 'download', 'href' => 'import-export.php?tab=export'],
            ['key' => 'ie-history', 'label' => 'Import History', 'icon' => 'history', 'href' => 'import-export.php?tab=history'],
            ['key' => 'ie-templates', 'label' => 'Download Templates', 'icon' => 'file-spreadsheet', 'href' => 'import-export.php?tab=templates'],
        ],
        'SaaS & Automation' => [
            ['key' => 'automation', 'label' => 'Automation Centre', 'icon' => 'zap', 'href' => 'automation.php'],
            ['key' => 'onboarding', 'label' => 'Setup Wizard', 'icon' => 'rocket', 'href' => 'onboarding.php'],
            ['key' => 'foundryx', 'label' => 'foundryX Website', 'icon' => 'globe', 'href' => 'foundryx.php'],
        ],
    ],
]);
?>

<?php if ($view === 'overview'): ?>
  <!-- Welcome Header -->
  <div class="hms-welcome-banner mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div style="position:relative;z-index:1;">
      <div class="small text-white-50 mb-1"><?php echo date('l, d F Y'); ?></div>
      <h2 class="h3 mb-1">Good Morning, Administrator</h2>
      <p class="mb-0 text-white-50">Monitor appointments, doctors, patients, revenue, and enquiries in real time.</p>
    </div>
    <div class="d-flex flex-wrap gap-2" style="position:relative;z-index:1;">
      <a href="admin-panel1.php?view=add-doctor" class="btn btn-light btn-sm fw-semibold rounded-3 px-3 py-2">
        <i data-lucide="user-plus" class="icon-sm me-1"></i>Add Doctor
      </a>
      <a href="export.php?type=appointments" class="btn btn-outline-light btn-sm fw-semibold rounded-3 px-3 py-2">
        <i data-lucide="download" class="icon-sm me-1"></i>Export CSV
      </a>
    </div>
  </div>

  <!-- 8 Real KPI Cards -->
  <div class="row g-3 mb-4">
    <?php
    $cards = [
      ['label' => 'Total Patients', 'val' => $kpi['patients'], 'icon' => 'users', 'bg' => '#EFF6FF', 'color' => '#2563EB', 'href' => 'admin-panel1.php?view=patients'],
      ['label' => 'Total Doctors', 'val' => $kpi['doctors'], 'icon' => 'stethoscope', 'bg' => '#ECFDF5', 'color' => '#0D9488', 'href' => 'admin-panel1.php?view=doctors'],
      ['label' => "Today's Appointments", 'val' => $kpi['today'], 'icon' => 'calendar-clock', 'bg' => '#F3E8FF', 'color' => '#7C3AED', 'href' => 'admin-panel1.php?view=appointments'],
      ['label' => 'Pending Approvals', 'val' => $kpi['pending'], 'icon' => 'clock', 'bg' => '#FEF3C7', 'color' => '#B45309', 'href' => 'admin-panel1.php?view=appointments'],
      ['label' => 'Completed Visits', 'val' => $kpi['completed'], 'icon' => 'badge-check', 'bg' => '#DCFCE7', 'color' => '#15803D', 'href' => 'admin-panel1.php?view=appointments'],
      ['label' => 'Cancelled / Rejected', 'val' => $kpi['cancelled'], 'icon' => 'x-circle', 'bg' => '#FEE2E2', 'color' => '#DC2626', 'href' => 'admin-panel1.php?view=appointments'],
      ['label' => 'Paid Revenue', 'val' => '₹' . number_format($kpi['revenue'], 0), 'icon' => 'wallet', 'bg' => '#E0F2FE', 'color' => '#0284C7', 'href' => 'admin-panel1.php?view=appointments'],
      ['label' => 'Patient Enquiries', 'val' => $kpi['enquiries'], 'icon' => 'mail', 'bg' => '#FCE7F3', 'color' => '#DB2777', 'href' => 'admin-panel1.php?view=enquiries'],
    ];
    foreach ($cards as $c): ?>
    <div class="col-6 col-xl-3">
      <a href="<?php echo e($c['href']); ?>" class="hms-stat-card">
        <div class="d-flex justify-content-between align-items-start">
          <span class="hms-stat-label"><?php echo e($c['label']); ?></span>
          <span class="hms-icon-box" style="width:40px;height:40px;border-radius:11px;background:<?php echo $c['bg']; ?>;color:<?php echo $c['color']; ?>;">
            <i data-lucide="<?php echo $c['icon']; ?>" class="icon-md"></i>
          </span>
        </div>
        <div class="hms-stat-val"><?php echo e((string)$c['val']); ?></div>
      </a>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Charts Grid -->
  <div class="row g-4 mb-4">
    <div class="col-lg-8">
      <div class="hms-card h-100">
        <div class="hms-card-header">
          <h3 class="h6 mb-0">Appointment Trends</h3>
          <span class="hms-badge badge-primary">Live Database Data</span>
        </div>
        <div class="hms-card-body">
          <canvas id="trendChart" height="110"></canvas>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="hms-card h-100">
        <div class="hms-card-header">
          <h3 class="h6 mb-0">Department Distribution</h3>
        </div>
        <div class="hms-card-body d-flex align-items-center justify-content-center">
          <canvas id="deptChart" height="210"></canvas>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="hms-card h-100">
        <div class="hms-card-header"><h3 class="h6 mb-0">Doctor Appointment Distribution</h3></div>
        <div class="hms-card-body"><canvas id="docChart" height="150"></canvas></div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="hms-card h-100">
        <div class="hms-card-header"><h3 class="h6 mb-0">Appointment Status Breakdown</h3></div>
        <div class="hms-card-body"><canvas id="statusChart" height="150"></canvas></div>
      </div>
    </div>
  </div>

  <!-- Recent Appointments -->
  <div class="hms-card">
    <div class="hms-card-header">
      <h3 class="h6 mb-0">Recent Appointments</h3>
      <a href="admin-panel1.php?view=appointments" class="btn-hms btn-hms-outline btn-hms-sm">View All</a>
    </div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead>
          <tr><th>ID</th><th>Patient</th><th>Doctor</th><th>Department</th><th>Date &amp; Time</th><th>Fee</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php
          $recent = $con->query("SELECT * FROM appointmenttb ORDER BY ID DESC LIMIT 6");
          while ($row = $recent->fetch_assoc()):
          ?>
          <tr>
            <td class="fw-semibold">#<?php echo (int)$row['ID']; ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="hms-avatar hms-avatar-sm"><?php echo e(hms_initials($row['fname'] . ' ' . $row['lname'])); ?></span>
                <div>
                  <div class="fw-semibold"><?php echo e($row['fname'] . ' ' . $row['lname']); ?></div>
                  <div class="text-secondary small"><?php echo e($row['contact']); ?></div>
                </div>
              </div>
            </td>
            <td>Dr. <?php echo e($row['doctor']); ?></td>
            <td><span class="hms-badge badge-neutral"><?php echo e($row['department'] ?: 'General'); ?></span></td>
            <td><?php echo hms_format_date($row['appdate']); ?><div class="text-secondary small"><?php echo hms_format_time($row['apptime']); ?></div></td>
            <td class="fw-semibold"><?php echo hms_currency($row['docFees']); ?></td>
            <td><?php echo hms_status_badge(hms_app_status($row)); ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function(){
      if (!window.Chart) return;
      var textColor = getComputedStyle(document.documentElement).getPropertyValue('--hms-text-secondary').trim() || '#64748B';
      var gridColor = getComputedStyle(document.documentElement).getPropertyValue('--hms-border').trim() || '#E2E8F0';
      Chart.defaults.color = textColor;
      Chart.defaults.font.family = "'Inter', sans-serif";

      new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
          labels: <?php echo json_encode($trendLabels); ?>,
          datasets: [{
            label: 'Appointments',
            data: <?php echo json_encode($trendCounts); ?>,
            borderColor: '#2563EB',
            backgroundColor: 'rgba(37,99,235,0.12)',
            fill: true, tension: 0.38, pointRadius: 4, pointBackgroundColor: '#2563EB'
          }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: gridColor } }, x: { grid: { display: false } } } }
      });

      new Chart(document.getElementById('deptChart'), {
        type: 'doughnut',
        data: {
          labels: <?php echo json_encode($deptLabels); ?>,
          datasets: [{ data: <?php echo json_encode($deptCounts); ?>, backgroundColor: ['#2563EB','#0D9488','#7C3AED','#F59E0B','#DC2626','#38BDF8'], borderWidth: 0 }]
        },
        options: { responsive: true, cutout: '66%', plugins: { legend: { position: 'bottom' } } }
      });

      new Chart(document.getElementById('docChart'), {
        type: 'bar',
        data: {
          labels: <?php echo json_encode($docLabels); ?>,
          datasets: [{ label: 'Appointments', data: <?php echo json_encode($docCounts); ?>, backgroundColor: '#0D9488', borderRadius: 8 }]
        },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, grid: { color: gridColor } }, y: { grid: { display: false } } } }
      });

      new Chart(document.getElementById('statusChart'), {
        type: 'bar',
        data: {
          labels: <?php echo json_encode($statusLabels); ?>,
          datasets: [{ label: 'Count', data: <?php echo json_encode($statusCounts); ?>, backgroundColor: ['#F59E0B','#15803D','#0D9488','#DC2626','#2563EB'], borderRadius: 8 }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: gridColor } }, x: { grid: { display: false } } } }
      });
    });
  </script>

<?php elseif ($view === 'patients'): ?>
  <?php
  $like = '%' . $search . '%';
  $cntStmt = $con->prepare('SELECT COUNT(*) FROM patreg WHERE fname LIKE ? OR lname LIKE ? OR email LIKE ? OR contact LIKE ?');
  $cntStmt->bind_param('ssss', $like, $like, $like, $like);
  $cntStmt->execute(); $cntStmt->bind_result($totalRows); $cntStmt->fetch(); $cntStmt->close();
  $totalPages = max(1, (int)ceil($totalRows / $perPage));
  $stmt = $con->prepare('SELECT pid, fname, lname, gender, email, contact, created_at FROM patreg WHERE fname LIKE ? OR lname LIKE ? OR email LIKE ? OR contact LIKE ? ORDER BY pid DESC LIMIT ? OFFSET ?');
  $stmt->bind_param('ssssii', $like, $like, $like, $like, $perPage, $offset);
  $stmt->execute(); $rows = $stmt->get_result();
  ?>
  <div class="hms-card">
    <div class="hms-card-header">
      <div>
        <h3 class="h6 mb-0">Registered Patients (<?php echo (int)$totalRows; ?>)</h3>
        <div class="text-secondary small">Passwords are strictly hashed and never displayed.</div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <form class="d-flex gap-2" method="get">
          <input type="hidden" name="view" value="patients">
          <input type="text" name="q" value="<?php echo e($search); ?>" class="form-control form-control-sm" placeholder="Search name, email, phone">
          <button class="btn-hms btn-hms-outline btn-hms-sm" type="submit"><i data-lucide="search" class="icon-xs"></i></button>
        </form>
        <a href="import-export.php?tab=import&module=patients" class="btn-hms btn-hms-outline btn-hms-sm"><i data-lucide="upload" class="icon-xs"></i>Bulk Import</a>
        <a href="export.php?type=patients&format=xlsx" class="btn-hms btn-hms-primary btn-hms-sm"><i data-lucide="download" class="icon-xs"></i>Export Excel</a>
        <a href="download-template.php?module=patients&format=xlsx&mode=sample" class="btn-hms btn-hms-outline btn-hms-sm"><i data-lucide="file-spreadsheet" class="icon-xs"></i>Template</a>
      </div>
    </div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>PID</th><th>Patient</th><th>Gender</th><th>Email</th><th>Contact</th><th>Registered</th></tr></thead>
        <tbody>
          <?php while ($r = $rows->fetch_assoc()): ?>
          <tr>
            <td class="fw-semibold">#<?php echo (int)$r['pid']; ?></td>
            <td><div class="d-flex align-items-center gap-2"><span class="hms-avatar hms-avatar-sm"><?php echo e(hms_initials($r['fname'] . ' ' . $r['lname'])); ?></span><span class="fw-semibold"><?php echo e($r['fname'] . ' ' . $r['lname']); ?></span></div></td>
            <td><?php echo e($r['gender']); ?></td>
            <td><?php echo e($r['email']); ?></td>
            <td><?php echo e($r['contact']); ?></td>
            <td class="text-secondary small"><?php echo hms_format_date($r['created_at']); ?></td>
          </tr>
          <?php endwhile; $stmt->close(); ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="hms-card-header border-top border-bottom-0">
      <span class="small text-secondary">Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
      <div class="d-flex gap-1">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <a href="?view=patients&q=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>" class="btn-hms btn-hms-sm <?php echo $i === $page ? 'btn-hms-primary' : 'btn-hms-outline'; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

<?php elseif ($view === 'doctors'): ?>
  <?php
  $like = '%' . $search . '%';
  $stmt = $con->prepare('SELECT id, username, email, spec, docFees, qualifications, experience_years, availability FROM doctb WHERE username LIKE ? OR email LIKE ? OR spec LIKE ? ORDER BY username ASC');
  $stmt->bind_param('sss', $like, $like, $like);
  $stmt->execute(); $rows = $stmt->get_result();
  ?>
  <div class="hms-card">
    <div class="hms-card-header">
      <h3 class="h6 mb-0">Medical Staff Directory</h3>
      <div class="d-flex flex-wrap gap-2">
        <form class="d-flex gap-2" method="get">
          <input type="hidden" name="view" value="doctors">
          <input type="text" name="q" value="<?php echo e($search); ?>" class="form-control form-control-sm" placeholder="Search doctor or dept">
          <button class="btn-hms btn-hms-outline btn-hms-sm" type="submit"><i data-lucide="search" class="icon-xs"></i></button>
        </form>
        <a href="admin-panel1.php?view=add-doctor" class="btn-hms btn-hms-primary btn-hms-sm"><i data-lucide="user-plus" class="icon-xs"></i>Add Doctor</a>
        <a href="import-export.php?tab=import&module=doctors" class="btn-hms btn-hms-teal btn-hms-sm"><i data-lucide="upload" class="icon-xs"></i>Bulk Import</a>
        <a href="export.php?type=doctors&format=xlsx" class="btn-hms btn-hms-outline btn-hms-sm"><i data-lucide="download" class="icon-xs"></i>Export Excel</a>
        <a href="download-template.php?module=doctors&format=xlsx&mode=sample" class="btn-hms btn-hms-outline btn-hms-sm"><i data-lucide="file-spreadsheet" class="icon-xs"></i>Template</a>
      </div>
    </div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>Doctor</th><th>Department</th><th>Email</th><th>Fee</th><th>Availability</th><th>Actions</th></tr></thead>
        <tbody>
          <?php while ($r = $rows->fetch_assoc()): ?>
          <tr>
            <td><div class="d-flex align-items-center gap-2"><span class="hms-avatar hms-avatar-sm"><?php echo e(hms_initials($r['username'])); ?></span><div><div class="fw-semibold">Dr. <?php echo e($r['username']); ?></div><div class="small text-secondary"><?php echo e($r['qualifications'] ?: 'Physician'); ?></div></div></div></td>
            <td><span class="hms-badge badge-primary"><?php echo e($r['spec']); ?></span></td>
            <td><?php echo e($r['email']); ?></td>
            <td class="fw-semibold"><?php echo hms_currency($r['docFees']); ?></td>
            <td class="small text-secondary"><?php echo e($r['availability']); ?></td>
            <td>
              <form method="post" id="delDoc<?php echo (int)$r['id']; ?>" class="d-inline">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="delete_doctor" value="1">
                <input type="hidden" name="doctor_id" value="<?php echo (int)$r['id']; ?>">
                <button type="button" class="btn btn-sm btn-outline-danger rounded-3" data-form="delDoc<?php echo (int)$r['id']; ?>" data-confirm="Remove Dr. <?php echo e($r['username']); ?> from the hospital directory?">
                  <i data-lucide="trash-2" class="icon-xs"></i>
                </button>
              </form>
            </td>
          </tr>
          <?php endwhile; $stmt->close(); ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($view === 'add-doctor'): ?>
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="hms-card">
        <div class="hms-card-header"><h3 class="h6 mb-0">Add New Doctor</h3></div>
        <div class="hms-card-body">
          <form method="post">
            <?php echo csrf_field(); ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Doctor Name *</label>
                <input type="text" name="doctor" class="form-control" placeholder="e.g. Rajesh" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email Address *</label>
                <input type="email" name="demail" class="form-control" placeholder="doctor@hospital.com" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Department / Specialization *</label>
                <select name="special" class="form-select" required>
                  <option value="General">General</option>
                  <option value="Cardiologist">Cardiologist</option>
                  <option value="Neurologist">Neurologist</option>
                  <option value="Pediatrician">Pediatrician</option>
                  <option value="Orthopaedics">Orthopaedics</option>
                  <option value="Dermatology">Dermatology</option>
                  <option value="Dentistry">Dentistry</option>
                  <option value="Ophthalmology">Ophthalmology</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Consultation Fee (₹) *</label>
                <input type="number" name="docFees" class="form-control" min="0" value="500" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Qualifications</label>
                <input type="text" name="qualifications" class="form-control" placeholder="e.g. MBBS, MD">
              </div>
              <div class="col-md-6">
                <label class="form-label">Experience (Years)</label>
                <input type="number" name="experience_years" class="form-control" min="0" placeholder="e.g. 8">
              </div>
              <div class="col-12">
                <label class="form-label">Availability</label>
                <input type="text" name="availability" class="form-control" value="Mon - Sat, 09:00 AM - 05:00 PM">
              </div>
              <div class="col-md-6">
                <label class="form-label">Password *</label>
                <input type="password" name="dpassword" class="form-control" minlength="6" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Confirm Password *</label>
                <input type="password" name="cdpassword" class="form-control" minlength="6" required>
              </div>
              <div class="col-12 pt-2 d-flex gap-2">
                <button type="submit" name="docsub" class="btn-hms btn-hms-primary"><i data-lucide="user-plus" class="icon-sm"></i>Add Doctor</button>
                <a href="admin-panel1.php?view=doctors" class="btn-hms btn-hms-outline">Cancel</a>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($view === 'appointments'): ?>
  <?php
  $like = '%' . $search . '%';
  $cntStmt = $con->prepare('SELECT COUNT(*) FROM appointmenttb WHERE fname LIKE ? OR lname LIKE ? OR doctor LIKE ? OR contact LIKE ?');
  $cntStmt->bind_param('ssss', $like, $like, $like, $like);
  $cntStmt->execute(); $cntStmt->bind_result($totalRows); $cntStmt->fetch(); $cntStmt->close();
  $totalPages = max(1, (int)ceil($totalRows / $perPage));
  $stmt = $con->prepare('SELECT * FROM appointmenttb WHERE fname LIKE ? OR lname LIKE ? OR doctor LIKE ? OR contact LIKE ? ORDER BY ID DESC LIMIT ? OFFSET ?');
  $stmt->bind_param('ssssii', $like, $like, $like, $like, $perPage, $offset);
  $stmt->execute(); $rows = $stmt->get_result();
  ?>
  <div class="hms-card">
    <div class="hms-card-header">
      <h3 class="h6 mb-0">All Appointments (<?php echo (int)$totalRows; ?>)</h3>
      <div class="d-flex flex-wrap gap-2">
        <form class="d-flex gap-2" method="get">
          <input type="hidden" name="view" value="appointments">
          <input type="text" name="q" value="<?php echo e($search); ?>" class="form-control form-control-sm" placeholder="Search patient, doctor, phone">
          <button class="btn-hms btn-hms-outline btn-hms-sm" type="submit"><i data-lucide="search" class="icon-xs"></i></button>
        </form>
        <a href="import-export.php?tab=import&module=appointments" class="btn-hms btn-hms-outline btn-hms-sm"><i data-lucide="upload" class="icon-xs"></i>Bulk Import</a>
        <a href="export.php?type=appointments&format=xlsx" class="btn-hms btn-hms-primary btn-hms-sm"><i data-lucide="download" class="icon-xs"></i>Export Excel</a>
        <a href="download-template.php?module=appointments&format=xlsx&mode=sample" class="btn-hms btn-hms-outline btn-hms-sm"><i data-lucide="file-spreadsheet" class="icon-xs"></i>Template</a>
      </div>
    </div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>ID</th><th>Patient</th><th>Doctor</th><th>Date &amp; Time</th><th>Fee</th><th>Status</th><th>Payment</th><th>Receipt</th></tr></thead>
        <tbody>
          <?php while ($r = $rows->fetch_assoc()): ?>
          <tr>
            <td class="fw-semibold">#<?php echo (int)$r['ID']; ?></td>
            <td><div class="fw-semibold"><?php echo e($r['fname'] . ' ' . $r['lname']); ?></div><div class="small text-secondary"><?php echo e($r['contact']); ?></div></td>
            <td>Dr. <?php echo e($r['doctor']); ?><div class="small text-secondary"><?php echo e($r['department'] ?: 'General'); ?></div></td>
            <td><?php echo hms_format_date($r['appdate']); ?><div class="small text-secondary"><?php echo hms_format_time($r['apptime']); ?></div></td>
            <td class="fw-semibold"><?php echo hms_currency($r['docFees']); ?></td>
            <td><?php echo hms_status_badge(hms_app_status($r)); ?></td>
            <td>
              <form method="post" class="d-flex gap-1 align-items-center">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="update_payment" value="1">
                <input type="hidden" name="app_id" value="<?php echo (int)$r['ID']; ?>">
                <select name="payment_status" class="form-select form-select-sm py-1" style="width:108px;">
                  <?php foreach (['Pending', 'Paid', 'Cancelled'] as $st): ?>
                    <option value="<?php echo $st; ?>" <?php echo ($r['payment_status'] ?? 'Pending') === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary rounded-3 py-1 px-2" title="Save Payment">
                  <i data-lucide="check" class="icon-xs"></i>
                </button>
              </form>
            </td>
            <td>
              <a href="receipt.php?ID=<?php echo (int)$r['ID']; ?>" target="_blank" class="btn-hms btn-hms-outline btn-hms-sm">
                <i data-lucide="file-down" class="icon-xs"></i>PDF
              </a>
            </td>
          </tr>
          <?php endwhile; $stmt->close(); ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="hms-card-header border-top border-bottom-0">
      <span class="small text-secondary">Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
      <div class="d-flex gap-1">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <a href="?view=appointments&q=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>" class="btn-hms btn-hms-sm <?php echo $i === $page ? 'btn-hms-primary' : 'btn-hms-outline'; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

<?php elseif ($view === 'prescriptions'): ?>
  <div class="hms-card">
    <div class="hms-card-header"><h3 class="h6 mb-0">Issued Prescriptions</h3></div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>App ID</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Diagnosis / Disease</th><th>Allergies</th><th>PDF</th></tr></thead>
        <tbody>
          <?php
          $pr = $con->query("SELECT * FROM prestb ORDER BY ID DESC LIMIT 50");
          while ($r = $pr->fetch_assoc()):
          ?>
          <tr>
            <td class="fw-semibold">#<?php echo (int)$r['ID']; ?></td>
            <td><?php echo e($r['fname'] . ' ' . $r['lname']); ?></td>
            <td>Dr. <?php echo e($r['doctor']); ?></td>
            <td><?php echo hms_format_date($r['appdate']); ?></td>
            <td><?php echo e($r['diagnosis'] ?: $r['disease']); ?></td>
            <td><?php echo e($r['allergy']); ?></td>
            <td><a href="receipt.php?ID=<?php echo (int)$r['ID']; ?>" target="_blank" class="btn-hms btn-hms-outline btn-hms-sm"><i data-lucide="file-down" class="icon-xs"></i>PDF</a></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($view === 'enquiries'): ?>
  <div class="hms-card">
    <div class="hms-card-header">
      <h3 class="h6 mb-0">Contact Enquiries</h3>
      <a href="export.php?type=enquiries" class="btn-hms btn-hms-primary btn-hms-sm"><i data-lucide="download" class="icon-xs"></i>CSV</a>
    </div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>Name</th><th>Email</th><th>Contact</th><th>Message</th><th>Received</th></tr></thead>
        <tbody>
          <?php
          $eq = $con->query("SELECT * FROM contact ORDER BY id DESC");
          while ($r = $eq->fetch_assoc()):
          ?>
          <tr>
            <td class="fw-semibold"><?php echo e($r['name']); ?></td>
            <td><?php echo e($r['email']); ?></td>
            <td><?php echo e($r['contact']); ?></td>
            <td style="max-width:340px;"><?php echo e($r['message']); ?></td>
            <td class="text-secondary small"><?php echo hms_format_date($r['created_at']); ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php
hms_render_shell_end();
include __DIR__ . '/include/ui_scripts.php';
?>
