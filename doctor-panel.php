<?php
require_once __DIR__ . '/include/bootstrap.php';
require_role('doctor');

$doctor = $_SESSION['dname'];

// Handle Doctor Appointment Status Actions (Accept, Reject, Complete, Cancel)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_status'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Invalid request token.');
        header('Location: doctor-panel.php?view=appointments');
        exit;
    }
    $appId = (int)($_POST['app_id'] ?? 0);
    $newStatus = $_POST['action_status'];
    $allowed = ['Approved', 'Rejected', 'Completed', 'Cancelled'];
    if ($appId > 0 && in_array($newStatus, $allowed, true)) {
        $docStatus = in_array($newStatus, ['Cancelled', 'Rejected'], true) ? 0 : 1;
        $stmt = $con->prepare('UPDATE appointmenttb SET approval_status = ?, doctorStatus = ? WHERE ID = ? AND LOWER(doctor) = LOWER(?)');
        $stmt->bind_param('siis', $newStatus, $docStatus, $appId, $doctor);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Appointment Updated', 'Status changed to ' . $newStatus . '.');
    }
    header('Location: doctor-panel.php?view=' . urlencode($_POST['return_view'] ?? 'appointments'));
    exit;
}

$view = $_GET['view'] ?? 'overview';
if (!in_array($view, ['overview', 'appointments', 'prescriptions'], true)) $view = 'overview';
$search = trim($_GET['q'] ?? '');

// KPI Counts
$kpi = ['today' => 0, 'upcoming' => 0, 'completed' => 0, 'pending' => 0, 'patients' => 0, 'prescriptions' => 0];
$q = $con->prepare("SELECT
    SUM(CASE WHEN appdate = CURDATE() THEN 1 ELSE 0 END) AS today,
    SUM(CASE WHEN appdate >= CURDATE() AND approval_status NOT IN ('Cancelled','Rejected','Completed') THEN 1 ELSE 0 END) AS upcoming,
    SUM(CASE WHEN approval_status = 'Completed' THEN 1 ELSE 0 END) AS completed,
    SUM(CASE WHEN approval_status = 'Pending' THEN 1 ELSE 0 END) AS pending,
    COUNT(DISTINCT pid) AS patients
    FROM appointmenttb WHERE LOWER(doctor) = LOWER(?)");
$q->bind_param('s', $doctor);
$q->execute();
$res = $q->get_result()->fetch_assoc();
$q->close();
if ($res) {
    foreach (['today', 'upcoming', 'completed', 'pending', 'patients'] as $k) $kpi[$k] = (int)($res[$k] ?? 0);
}
$pq = $con->prepare('SELECT COUNT(*) FROM prestb WHERE LOWER(doctor) = LOWER(?)');
$pq->bind_param('s', $doctor); $pq->execute(); $pq->bind_result($kpi['prescriptions']); $pq->fetch(); $pq->close();

// Chart Data for Doctor
$cLabels = []; $cVals = [];
$cq = $con->prepare("SELECT approval_status, COUNT(*) AS cnt FROM appointmenttb WHERE LOWER(doctor) = LOWER(?) GROUP BY approval_status");
$cq->bind_param('s', $doctor); $cq->execute(); $cr = $cq->get_result();
while ($row = $cr->fetch_assoc()) { $cLabels[] = $row['approval_status']; $cVals[] = (int)$row['cnt']; }
$cq->close();

$pageTitle = 'Doctor Workspace — Global Hospitals';
$loadCharts = ($view === 'overview');
include __DIR__ . '/include/ui_head.php';

hms_render_shell_start([
    'role' => 'doctor',
    'userName' => 'Dr. ' . $doctor,
    'userSub' => $_SESSION['dspec'] ?? 'Physician',
    'pageHeading' => $view === 'overview' ? 'Doctor Dashboard' : ucfirst($view),
    'breadcrumb' => 'Doctor Portal / ' . ucfirst($view),
    'activeKey' => $view,
    'logoutUrl' => 'logout1.php',
    'navGroups' => [
        'Workspace' => [
            ['key' => 'overview', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => 'doctor-panel.php?view=overview'],
            ['key' => 'appointments', 'label' => 'Appointments', 'icon' => 'calendar-check', 'href' => 'doctor-panel.php?view=appointments'],
            ['key' => 'prescriptions', 'label' => 'Prescriptions', 'icon' => 'file-text', 'href' => 'doctor-panel.php?view=prescriptions'],
        ],
    ],
]);
?>

<?php if ($view === 'overview'): ?>
  <div class="hms-welcome-banner mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div style="position:relative;z-index:1;">
      <div class="small text-white-50 mb-1"><?php echo date('l, d F Y'); ?></div>
      <h2 class="h3 mb-1">Welcome back, Dr. <?php echo e($doctor); ?></h2>
      <p class="mb-0 text-white-50">You have <strong><?php echo $kpi['pending']; ?></strong> pending approval<?php echo $kpi['pending'] === 1 ? '' : 's'; ?> and <strong><?php echo $kpi['today']; ?></strong> appointment<?php echo $kpi['today'] === 1 ? '' : 's'; ?> today.</p>
    </div>
    <a href="doctor-panel.php?view=appointments" class="btn btn-light btn-sm fw-semibold rounded-3 px-3 py-2" style="position:relative;z-index:1;">
      <i data-lucide="calendar-check" class="icon-sm me-1"></i>Manage Schedule
    </a>
  </div>

  <div class="row g-3 mb-4">
    <?php
    $cards = [
      ['label' => "Today's Appointments", 'val' => $kpi['today'], 'icon' => 'calendar-clock', 'bg' => '#EFF6FF', 'color' => '#2563EB'],
      ['label' => 'Pending Approval', 'val' => $kpi['pending'], 'icon' => 'clock', 'bg' => '#FEF3C7', 'color' => '#B45309'],
      ['label' => 'Completed Visits', 'val' => $kpi['completed'], 'icon' => 'badge-check', 'bg' => '#DCFCE7', 'color' => '#15803D'],
      ['label' => 'Total Patients', 'val' => $kpi['patients'], 'icon' => 'users', 'bg' => '#ECFDF5', 'color' => '#0D9488'],
      ['label' => 'Upcoming', 'val' => $kpi['upcoming'], 'icon' => 'calendar', 'bg' => '#F3E8FF', 'color' => '#7C3AED'],
      ['label' => 'Prescriptions Issued', 'val' => $kpi['prescriptions'], 'icon' => 'file-text', 'bg' => '#E0F2FE', 'color' => '#0284C7'],
    ];
    foreach ($cards as $c): ?>
    <div class="col-6 col-lg-4 col-xl-2">
      <div class="hms-stat-card">
        <span class="hms-icon-box" style="width:38px;height:38px;border-radius:10px;background:<?php echo $c['bg']; ?>;color:<?php echo $c['color']; ?>;">
          <i data-lucide="<?php echo $c['icon']; ?>" class="icon-sm"></i>
        </span>
        <div class="hms-stat-val" style="font-size:1.5rem;"><?php echo $c['val']; ?></div>
        <div class="hms-stat-label"><?php echo e($c['label']); ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="hms-card h-100">
        <div class="hms-card-header">
          <h3 class="h6 mb-0">Recent Appointments</h3>
          <a href="doctor-panel.php?view=appointments" class="btn-hms btn-hms-outline btn-hms-sm">View All</a>
        </div>
        <div class="hms-table-wrap">
          <table class="hms-table">
            <thead><tr><th>Patient</th><th>Date &amp; Time</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php
              $st = $con->prepare('SELECT * FROM appointmenttb WHERE LOWER(doctor) = LOWER(?) ORDER BY ID DESC LIMIT 6');
              $st->bind_param('s', $doctor); $st->execute(); $rs = $st->get_result();
              while ($r = $rs->fetch_assoc()):
                $status = hms_app_status($r);
              ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <span class="hms-avatar hms-avatar-sm"><?php echo e(hms_initials($r['fname'] . ' ' . $r['lname'])); ?></span>
                    <div><div class="fw-semibold"><?php echo e($r['fname'] . ' ' . $r['lname']); ?></div><div class="small text-secondary"><?php echo e($r['contact']); ?></div></div>
                  </div>
                </td>
                <td><?php echo hms_format_date($r['appdate']); ?><div class="small text-secondary"><?php echo hms_format_time($r['apptime']); ?></div></td>
                <td><?php echo hms_status_badge($status); ?></td>
                <td>
                  <?php if (!in_array($status, ['Cancelled', 'Rejected'], true)): ?>
                    <a href="prescribe.php?ID=<?php echo (int)$r['ID']; ?>" class="btn-hms btn-hms-teal btn-hms-sm">
                      <i data-lucide="file-plus" class="icon-xs"></i>Prescribe
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endwhile; $st->close(); ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="hms-card h-100">
        <div class="hms-card-header"><h3 class="h6 mb-0">Consultation Status</h3></div>
        <div class="hms-card-body d-flex align-items-center justify-content-center">
          <canvas id="docStatusChart" height="220"></canvas>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function(){
      if (!window.Chart) return;
      new Chart(document.getElementById('docStatusChart'), {
        type: 'doughnut',
        data: {
          labels: <?php echo json_encode($cLabels); ?>,
          datasets: [{ data: <?php echo json_encode($cVals); ?>, backgroundColor: ['#2563EB','#15803D','#0D9488','#F59E0B','#DC2626'], borderWidth: 0 }]
        },
        options: { responsive: true, cutout: '65%', plugins: { legend: { position: 'bottom' } } }
      });
    });
  </script>

<?php elseif ($view === 'appointments'): ?>
  <?php
  $like = '%' . $search . '%';
  $st = $con->prepare('SELECT * FROM appointmenttb WHERE LOWER(doctor) = LOWER(?) AND (fname LIKE ? OR lname LIKE ? OR contact LIKE ?) ORDER BY ID DESC');
  $st->bind_param('ssss', $doctor, $like, $like, $like);
  $st->execute(); $rs = $st->get_result();
  ?>
  <div class="hms-card">
    <div class="hms-card-header">
      <h3 class="h6 mb-0">Appointment Management</h3>
      <form class="d-flex gap-2" method="get">
        <input type="hidden" name="view" value="appointments">
        <input type="text" name="q" value="<?php echo e($search); ?>" class="form-control form-control-sm" placeholder="Search patient or phone">
        <button class="btn-hms btn-hms-outline btn-hms-sm" type="submit"><i data-lucide="search" class="icon-xs"></i></button>
      </form>
    </div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>ID</th><th>Patient</th><th>Contact</th><th>Date &amp; Time</th><th>Fee</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php while ($r = $rs->fetch_assoc()):
            $status = hms_app_status($r);
          ?>
          <tr>
            <td class="fw-semibold">#<?php echo (int)$r['ID']; ?></td>
            <td><div class="fw-semibold"><?php echo e($r['fname'] . ' ' . $r['lname']); ?></div><div class="small text-secondary"><?php echo e($r['gender']); ?> &bull; <?php echo e($r['email']); ?></div></td>
            <td><?php echo e($r['contact']); ?></td>
            <td><?php echo hms_format_date($r['appdate']); ?><div class="small text-secondary"><?php echo hms_format_time($r['apptime']); ?></div></td>
            <td class="fw-semibold"><?php echo hms_currency($r['docFees']); ?></td>
            <td><?php echo hms_status_badge($status); ?></td>
            <td>
              <div class="d-flex flex-wrap gap-1">
                <?php if ($status === 'Pending'): ?>
                  <form method="post" class="d-inline">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="app_id" value="<?php echo (int)$r['ID']; ?>">
                    <input type="hidden" name="return_view" value="appointments">
                    <button name="action_status" value="Approved" class="btn btn-sm btn-success rounded-3 py-1 px-2" title="Approve"><i data-lucide="check" class="icon-xs"></i></button>
                    <button name="action_status" value="Rejected" class="btn btn-sm btn-outline-danger rounded-3 py-1 px-2" title="Reject"><i data-lucide="x" class="icon-xs"></i></button>
                  </form>
                <?php endif; ?>
                <?php if ($status === 'Approved'): ?>
                  <form method="post" class="d-inline">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="app_id" value="<?php echo (int)$r['ID']; ?>">
                    <input type="hidden" name="return_view" value="appointments">
                    <button name="action_status" value="Completed" class="btn btn-sm btn-outline-success rounded-3 py-1 px-2" title="Mark Completed"><i data-lucide="badge-check" class="icon-xs"></i></button>
                    <button name="action_status" value="Cancelled" class="btn btn-sm btn-outline-danger rounded-3 py-1 px-2" title="Cancel"><i data-lucide="x-circle" class="icon-xs"></i></button>
                  </form>
                <?php endif; ?>
                <?php if (!in_array($status, ['Cancelled', 'Rejected'], true)): ?>
                  <a href="prescribe.php?ID=<?php echo (int)$r['ID']; ?>" class="btn btn-sm btn-primary rounded-3 py-1 px-2" title="Create Prescription">
                    <i data-lucide="file-plus" class="icon-xs"></i>
                  </a>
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
    <div class="hms-card-header"><h3 class="h6 mb-0">My Issued Prescriptions</h3></div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>App ID</th><th>Patient</th><th>Date</th><th>Diagnosis</th><th>Allergies</th><th>PDF</th></tr></thead>
        <tbody>
          <?php
          $st = $con->prepare('SELECT * FROM prestb WHERE LOWER(doctor) = LOWER(?) ORDER BY ID DESC');
          $st->bind_param('s', $doctor); $st->execute(); $rs = $st->get_result();
          while ($r = $rs->fetch_assoc()):
          ?>
          <tr>
            <td class="fw-semibold">#<?php echo (int)$r['ID']; ?></td>
            <td class="fw-semibold"><?php echo e($r['fname'] . ' ' . $r['lname']); ?></td>
            <td><?php echo hms_format_date($r['appdate']); ?></td>
            <td><?php echo e($r['diagnosis'] ?: $r['disease']); ?></td>
            <td><?php echo e($r['allergy']); ?></td>
            <td><a href="receipt.php?ID=<?php echo (int)$r['ID']; ?>" target="_blank" class="btn-hms btn-hms-outline btn-hms-sm"><i data-lucide="file-down" class="icon-xs"></i>PDF</a></td>
          </tr>
          <?php endwhile; $st->close(); ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php
hms_render_shell_end();
include __DIR__ . '/include/ui_scripts.php';
?>
