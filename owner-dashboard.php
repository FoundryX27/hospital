<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/saas_core.php';
require_once __DIR__ . '/include/mail_service.php';
hms_ensure_saas($con);
fx_ensure_enquiry_table($con);
require_owner();

// Handle Business Enquiry status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_enq_status']) && verify_csrf($_POST['csrf_token'] ?? '')) {
    $eid = (int)($_POST['enq_id'] ?? 0);
    $stVal = trim($_POST['enquiry_status'] ?? 'New');
    $allowed = ['New','Contacted','Demo Scheduled','Demo Completed','Quotation Sent','Follow-up Required','Interested','Converted','Closed'];
    if ($eid > 0 && in_array($stVal, $allowed, true)) {
        $us = $con->prepare('UPDATE business_enquiries SET enquiry_status = ? WHERE id = ?');
        $us->bind_param('si', $stVal, $eid); $us->execute(); $us->close();
        set_flash('success', 'Status Updated', "Enquiry status changed to $stVal.");
    }
    header('Location: owner-dashboard.php?view=enquiries');
    exit;
}

// Handle Hospital Status Actions (Activate / Suspend)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hosp_action'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $hid = (int)($_POST['hospital_id'] ?? 0);
        $newStatus = $_POST['hosp_action'] === 'activate' ? 'Active' : 'Suspended';
        if ($hid > 0) {
            $st = $con->prepare('UPDATE hospitals SET status = ? WHERE id = ?');
            $st->bind_param('si', $newStatus, $hid); $st->execute(); $st->close();
            if ($newStatus === 'Active') {
                $con->query("UPDATE hospital_subscriptions SET status = 'active', starts_at = COALESCE(starts_at, CURDATE()), ends_at = COALESCE(ends_at, DATE_ADD(CURDATE(), INTERVAL 1 MONTH)) WHERE hospital_id = $hid AND status = 'pending'");
            }
            hms_log_tenant_audit($con, $hid, 'owner', $_SESSION['owner_name'] ?? 'owner', 'HOSPITAL_' . strtoupper($newStatus), "Changed status to $newStatus");
            set_flash('success', 'Hospital Updated', "Hospital #$hid status changed to $newStatus.");
        }
    }
    header('Location: owner-dashboard.php?view=hospitals');
    exit;
}

$view = $_GET['view'] ?? 'overview';
if (!in_array($view, ['overview', 'hospitals', 'plans', 'maintenance', 'enquiries', 'audit'], true)) $view = 'overview';

// Real SaaS KPIs (zero patient medical records exposed!)
$totalHosp = (int)$con->query('SELECT COUNT(*) FROM hospitals')->fetch_row()[0];
$activeHosp = (int)$con->query("SELECT COUNT(*) FROM hospitals WHERE status='Active'")->fetch_row()[0];
$pendingEnq = (int)$con->query("SELECT COUNT(*) FROM demo_enquiries WHERE status='New'")->fetch_row()[0];
$mrr = (float)$con->query("SELECT COALESCE(SUM(CASE WHEN billing_cycle='annual' THEN amount/12 ELSE amount END),0) FROM hospital_subscriptions WHERE status='active'")->fetch_row()[0];
$arr = $mrr * 12;
$collected = (float)$con->query("SELECT COALESCE(SUM(amount),0) FROM hospital_subscriptions WHERE status='active'")->fetch_row()[0];

$planDist = $con->query("SELECT p.name, COUNT(h.id) AS cnt FROM subscription_plans p LEFT JOIN hospitals h ON h.plan_id = p.id GROUP BY p.id ORDER BY p.monthly_price ASC")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'foundryX Owner Console — Smarter Healthcare. Seamless Automation.';
$loadCharts = ($view === 'overview');
include __DIR__ . '/include/ui_head.php';
hms_render_shell_start([
    'role' => 'admin',
    'userName' => $_SESSION['owner_name'] ?? 'FoundryX Owner',
    'userSub' => 'Platform Owner',
    'pageHeading' => 'FoundryX Owner Dashboard',
    'breadcrumb' => 'foundryX SaaS / ' . ucfirst($view),
    'activeKey' => 'own-' . $view,
    'logoutUrl' => 'logout1.php',
    'navGroups' => [
        'Control Plane' => [
            ['key' => 'own-overview', 'label' => 'SaaS Overview', 'icon' => 'layout-dashboard', 'href' => 'owner-dashboard.php?view=overview'],
            ['key' => 'own-hospitals', 'label' => 'Hospitals', 'icon' => 'building-2', 'href' => 'owner-dashboard.php?view=hospitals'],
            ['key' => 'own-plans', 'label' => 'Subscription Plans', 'icon' => 'credit-card', 'href' => 'owner-dashboard.php?view=plans'],
            ['key' => 'own-maintenance', 'label' => 'Maintenance', 'icon' => 'wrench', 'href' => 'owner-dashboard.php?view=maintenance'],
            ['key' => 'own-enquiries', 'label' => 'Demo Enquiries', 'icon' => 'inbox', 'href' => 'owner-dashboard.php?view=enquiries'],
            ['key' => 'own-audit', 'label' => 'Platform Audit Logs', 'icon' => 'scroll-text', 'href' => 'owner-dashboard.php?view=audit'],
        ],
        'Links' => [
            ['key' => 'foundryx', 'label' => 'Public Website', 'icon' => 'globe', 'href' => 'foundryx.php'],
        ],
    ],
]);
?>

<?php if ($view === 'overview'): ?>
  <div class="hms-welcome-banner mb-4">
    <div class="small text-white-50 mb-1">FoundryX Multi-Tenant Control Plane</div>
    <h2 class="h3 mb-1">foundryX Platform Overview</h2>
    <p class="mb-0 text-white-50">Monitor hospital tenants, subscription revenue, and enquiries. Patient clinical records remain strictly isolated.</p>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-6 col-xl-2"><div class="hms-stat-card"><div class="hms-stat-label">Total Hospitals</div><div class="hms-stat-val"><?php echo $totalHosp; ?></div></div></div>
    <div class="col-6 col-xl-2"><div class="hms-stat-card"><div class="hms-stat-label">Active Hospitals</div><div class="hms-stat-val text-success"><?php echo $activeHosp; ?></div></div></div>
    <div class="col-6 col-xl-2"><div class="hms-stat-card"><div class="hms-stat-label">MRR</div><div class="hms-stat-val" style="font-size:1.35rem;">₹<?php echo number_format($mrr, 0); ?></div></div></div>
    <div class="col-6 col-xl-2"><div class="hms-stat-card"><div class="hms-stat-label">ARR</div><div class="hms-stat-val" style="font-size:1.35rem;">₹<?php echo number_format($arr, 0); ?></div></div></div>
    <div class="col-6 col-xl-2"><div class="hms-stat-card"><div class="hms-stat-label">Collected</div><div class="hms-stat-val" style="font-size:1.35rem;">₹<?php echo number_format($collected, 0); ?></div></div></div>
    <div class="col-6 col-xl-2"><div class="hms-stat-card"><div class="hms-stat-label">Demo Enquiries</div><div class="hms-stat-val text-primary"><?php echo $pendingEnq; ?></div></div></div>
  </div>

  <div class="row g-4">
    <div class="col-lg-5">
      <div class="hms-card h-100">
        <div class="hms-card-header"><h3 class="h6 mb-0">Subscription Plan Distribution</h3></div>
        <div class="hms-card-body"><canvas id="planChart" height="220"></canvas></div>
      </div>
    </div>
    <div class="col-lg-7">
      <div class="hms-card h-100">
        <div class="hms-card-header"><h3 class="h6 mb-0">Registered Hospitals</h3><a href="owner-dashboard.php?view=hospitals" class="btn-hms btn-hms-outline btn-hms-sm">Manage</a></div>
        <div class="hms-table-wrap">
          <table class="hms-table">
            <thead><tr><th>Code</th><th>Hospital</th><th>Plan</th><th>Status</th></tr></thead>
            <tbody>
              <?php
              $hs = $con->query('SELECT h.*, p.name AS plan_name FROM hospitals h LEFT JOIN subscription_plans p ON h.plan_id = p.id ORDER BY h.id DESC LIMIT 8');
              while ($r = $hs->fetch_assoc()): ?>
              <tr>
                <td class="fw-semibold"><?php echo e($r['code']); ?></td>
                <td><div class="fw-semibold"><?php echo e($r['name']); ?></div><div class="small text-secondary"><?php echo e($r['city']); ?></div></td>
                <td><span class="hms-badge badge-primary"><?php echo e($r['plan_name'] ?: '—'); ?></span></td>
                <td><?php echo hms_status_badge($r['status']); ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <script>
    document.addEventListener('DOMContentLoaded', function(){
      if (!window.Chart) return;
      new Chart(document.getElementById('planChart'), {
        type: 'doughnut',
        data: {
          labels: <?php echo json_encode(array_column($planDist, 'name')); ?>,
          datasets: [{ data: <?php echo json_encode(array_map('intval', array_column($planDist, 'cnt'))); ?>, backgroundColor: ['#38BDF8','#0D9488','#2563EB','#7C3AED'], borderWidth: 0 }]
        },
        options: { responsive: true, cutout: '64%', plugins: { legend: { position: 'bottom' } } }
      });
    });
  </script>

<?php elseif ($view === 'hospitals'): ?>
  <div class="hms-card">
    <div class="hms-card-header"><h3 class="h6 mb-0">All Hospital Tenants</h3></div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>Code</th><th>Hospital</th><th>Contact</th><th>Plan</th><th>Onboarding</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php
          $hs = $con->query('SELECT h.*, p.name AS plan_name FROM hospitals h LEFT JOIN subscription_plans p ON h.plan_id = p.id ORDER BY h.id DESC');
          while ($r = $hs->fetch_assoc()): ?>
          <tr>
            <td class="fw-semibold"><?php echo e($r['code']); ?></td>
            <td><div class="fw-semibold"><?php echo e($r['name']); ?></div><div class="small text-secondary"><?php echo e($r['city']); ?></div></td>
            <td class="small"><?php echo e($r['email']); ?><div class="text-secondary"><?php echo e($r['phone']); ?></div></td>
            <td><span class="hms-badge badge-primary"><?php echo e($r['plan_name'] ?: '—'); ?></span></td>
            <td class="small">Step <?php echo (int)$r['onboarding_step']; ?>/10</td>
            <td><?php echo hms_status_badge($r['status']); ?></td>
            <td>
              <form method="post" class="d-inline">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="hospital_id" value="<?php echo (int)$r['id']; ?>">
                <?php if ($r['status'] !== 'Active'): ?>
                  <button name="hosp_action" value="activate" class="btn btn-sm btn-success rounded-3">Activate</button>
                <?php else: ?>
                  <button name="hosp_action" value="suspend" class="btn btn-sm btn-outline-danger rounded-3">Suspend</button>
                <?php endif; ?>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($view === 'plans'): ?>
  <div class="row g-4">
    <?php
    $pls = $con->query('SELECT * FROM subscription_plans ORDER BY monthly_price ASC');
    while ($pl = $pls->fetch_assoc()): ?>
    <div class="col-md-6 col-xl-3">
      <div class="hms-card p-4 h-100">
        <h3 class="h5 mb-1"><?php echo e($pl['name']); ?></h3>
        <div class="fw-bold fs-4 text-primary my-2">₹<?php echo number_format((float)$pl['monthly_price'], 0); ?><span class="fs-6 text-secondary fw-normal">/mo</span></div>
        <div class="small text-secondary mb-2">Annual: ₹<?php echo number_format((float)$pl['annual_price'], 0); ?></div>
        <div class="small">Doctors: <strong><?php echo (int)$pl['doctor_limit']; ?></strong> &bull; Staff: <strong><?php echo (int)$pl['staff_limit']; ?></strong></div>
      </div>
    </div>
    <?php endwhile; ?>
  </div>

<?php elseif ($view === 'maintenance'): ?>
  <?php
  $mRows = $con->query("SELECT m.*, h.name AS hosp_name, h.code AS hosp_code FROM maintenance_subscriptions m LEFT JOIN hospitals h ON m.hospital_id = h.id ORDER BY m.id DESC")->fetch_all(MYSQLI_ASSOC);
  $mTotal = count($mRows);
  $mActiveRev = 0; $mPendingRev = 0;
  foreach ($mRows as $mr) {
      if ($mr['status'] === 'active' && !$mr['waived']) $mActiveRev += ((int)$mr['annual_amount_paise'] / 100);
      elseif ($mr['status'] === 'pending' && !$mr['waived']) $mPendingRev += ((int)$mr['annual_amount_paise'] / 100);
  }
  ?>
  <div class="row g-3 mb-4">
    <div class="col-md-4"><div class="hms-stat-card"><div class="hms-stat-label">Maintenance Customers</div><div class="hms-stat-val"><?php echo $mTotal; ?></div></div></div>
    <div class="col-md-4"><div class="hms-stat-card"><div class="hms-stat-label">Active Annual Maintenance Revenue</div><div class="hms-stat-val text-success">₹<?php echo number_format($mActiveRev, 0); ?></div></div></div>
    <div class="col-md-4"><div class="hms-stat-card"><div class="hms-stat-label">Pending Maintenance Revenue</div><div class="hms-stat-val text-warning">₹<?php echo number_format($mPendingRev, 0); ?></div></div></div>
  </div>
  <div class="hms-card">
    <div class="hms-card-header"><h3 class="h6 mb-0">Annual Maintenance Subscriptions (₹999/mo = ₹11,988/yr)</h3><span class="hms-badge badge-neutral">Tracked separately from base SaaS MRR</span></div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>Hospital</th><th>Billing Method</th><th>Monthly</th><th>Annual</th><th>Status</th><th>Waived</th></tr></thead>
        <tbody>
          <?php if (!$mRows): ?><tr><td colspan="6" class="text-center text-secondary py-4">No annual maintenance subscriptions recorded yet.</td></tr><?php endif; ?>
          <?php foreach ($mRows as $mr): ?>
          <tr>
            <td class="fw-semibold"><?php echo e($mr['hosp_name'] ?: $mr['hosp_code']); ?></td>
            <td class="small"><?php echo e($mr['billing_method'] === 'monthly_recurring' ? 'Monthly Recurring' : 'Annual Upfront'); ?></td>
            <td>₹<?php echo number_format(((int)$mr['monthly_amount_paise'])/100, 0); ?></td>
            <td class="fw-semibold">₹<?php echo number_format(((int)$mr['annual_amount_paise'])/100, 0); ?></td>
            <td><?php echo hms_status_badge(ucfirst($mr['status'])); ?></td>
            <td><?php echo $mr['waived'] ? 'Yes' : 'No'; ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($view === 'enquiries'): ?>
  <?php
  $beRows = $con->query('SELECT * FROM business_enquiries ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
  $beTotal = count($beRows);
  $beToday = (int)$con->query('SELECT COUNT(*) FROM business_enquiries WHERE DATE(created_at) = CURDATE()')->fetch_row()[0];
  $beConv  = (int)$con->query("SELECT COUNT(*) FROM business_enquiries WHERE enquiry_status = 'Converted'")->fetch_row()[0];
  $beQueue = (int)$con->query("SELECT COUNT(*) FROM business_enquiries WHERE owner_email_status <> 'sent'")->fetch_row()[0];
  ?>
  <div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="hms-stat-card"><div class="hms-stat-label">Total Enquiries</div><div class="hms-stat-val"><?php echo $beTotal; ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="hms-stat-card"><div class="hms-stat-label">Today's Enquiries</div><div class="hms-stat-val text-primary"><?php echo $beToday; ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="hms-stat-card"><div class="hms-stat-label">Converted Customers</div><div class="hms-stat-val text-success"><?php echo $beConv; ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="hms-stat-card"><div class="hms-stat-label">Queued / Failed Emails</div><div class="hms-stat-val text-warning"><?php echo $beQueue; ?></div></div></div>
  </div>
  <div class="hms-card">
    <div class="hms-card-header"><h3 class="h6 mb-0">Sales &amp; Business Enquiries</h3><span class="hms-badge badge-neutral">Receiver: foundryx27@gmail.com</span></div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>Ref ID</th><th>Hospital</th><th>Contact</th><th>Type &amp; Plan</th><th>Email Status</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if (!$beRows): ?><tr><td colspan="7" class="text-center text-secondary py-4">No business enquiries submitted yet.</td></tr><?php endif; ?>
          <?php foreach ($beRows as $r):
            $phClean = preg_replace('/\D+/', '', $r['phone']);
          ?>
          <tr>
            <td class="fw-semibold small"><?php echo e($r['enquiry_reference']); ?></td>
            <td><div class="fw-semibold"><?php echo e($r['hospital_name']); ?></div><div class="small text-secondary"><?php echo e(trim(($r['city'] ?? '') . ', ' . ($r['state'] ?? ''), ', ')); ?></div></td>
            <td class="small"><?php echo e($r['contact_person']); ?><div class="text-secondary"><?php echo e($r['phone']); ?> &bull; <?php echo e($r['email']); ?></div></td>
            <td class="small"><div><?php echo e($r['enquiry_type']); ?></div><span class="hms-badge badge-primary"><?php echo e($r['interested_plan']); ?></span></td>
            <td><span class="hms-badge <?php echo $r['owner_email_status']==='sent' ? 'badge-success' : 'badge-warning'; ?>"><?php echo e(ucfirst($r['owner_email_status'])); ?></span></td>
            <td>
              <form method="post" class="d-flex gap-1 align-items-center">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="update_enq_status" value="1">
                <input type="hidden" name="enq_id" value="<?php echo (int)$r['id']; ?>">
                <select name="enquiry_status" class="form-select form-select-sm py-1" style="width:140px;">
                  <?php foreach (['New','Contacted','Demo Scheduled','Demo Completed','Quotation Sent','Follow-up Required','Interested','Converted','Closed'] as $stOpt): ?>
                    <option <?php echo $r['enquiry_status'] === $stOpt ? 'selected' : ''; ?>><?php echo $stOpt; ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-outline-primary rounded-3 py-1 px-2"><i data-lucide="check" class="icon-xs"></i></button>
              </form>
            </td>
            <td>
              <div class="d-flex gap-1">
                <a href="tel:<?php echo e($phClean); ?>" class="btn btn-sm btn-outline-secondary rounded-3" title="Call"><i data-lucide="phone" class="icon-xs"></i></a>
                <a href="mailto:<?php echo e($r['email']); ?>" class="btn btn-sm btn-outline-primary rounded-3" title="Email"><i data-lucide="mail" class="icon-xs"></i></a>
                <a href="https://wa.me/<?php echo e($phClean); ?>" target="_blank" class="btn btn-sm btn-outline-success rounded-3" title="WhatsApp"><i data-lucide="message-circle" class="icon-xs"></i></a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($view === 'audit'): ?>
  <div class="hms-card">
    <div class="hms-card-header"><h3 class="h6 mb-0">Platform Audit Logs</h3></div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>Time</th><th>Hospital ID</th><th>Actor</th><th>Action</th><th>Details</th></tr></thead>
        <tbody>
          <?php
          $lg = $con->query('SELECT * FROM tenant_audit_logs ORDER BY id DESC LIMIT 60');
          while ($r = $lg->fetch_assoc()): ?>
          <tr>
            <td class="small text-secondary"><?php echo date('d M Y H:i', strtotime($r['created_at'])); ?></td>
            <td>#<?php echo (int)$r['hospital_id']; ?></td>
            <td><?php echo e($r['actor_name']); ?> <span class="small text-secondary">(<?php echo e($r['actor_role']); ?>)</span></td>
            <td><span class="hms-badge badge-neutral"><?php echo e($r['action']); ?></span></td>
            <td class="small"><?php echo e($r['details']); ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php hms_render_shell_end(); include __DIR__ . '/include/ui_scripts.php'; ?>
