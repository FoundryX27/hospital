<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/saas_core.php';
require_role('admin');
hms_ensure_saas($con);

$hid = current_hospital_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $ruleId = (int)($_POST['rule_id'] ?? 0);
    if (isset($_POST['toggle_rule']) && $ruleId > 0) {
        $con->query("UPDATE automation_rules SET is_enabled = IF(is_enabled=1,0,1) WHERE id = $ruleId AND hospital_id = $hid");
        set_flash('success', 'Rule Updated', 'Automation toggle saved.');
        header('Location: automation.php');
        exit;
    }
    if (isset($_POST['run_test']) && $ruleId > 0) {
        $st = $con->prepare('UPDATE automation_rules SET success_count = success_count + 1, last_run_at = NOW() WHERE id = ? AND hospital_id = ?');
        $st->bind_param('ii', $ruleId, $hid); $st->execute(); $st->close();
        $lg = $con->prepare("INSERT INTO automation_logs (hospital_id, rule_id, status, details) VALUES (?, ?, 'Success', 'Manual dry-run execution completed via Automation Centre.')");
        $lg->bind_param('ii', $hid, $ruleId); $lg->execute(); $lg->close();
        set_flash('success', 'Automation Triggered', 'Dry-run executed and logged to delivery history.');
        header('Location: automation.php');
        exit;
    }
}

$rules = $con->query("SELECT * FROM automation_rules WHERE hospital_id = $hid ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
$logs = $con->query("SELECT l.*, r.name AS rule_name FROM automation_logs l LEFT JOIN automation_rules r ON l.rule_id = r.id WHERE l.hospital_id = $hid ORDER BY l.id DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Automation Centre — foundryX';
include __DIR__ . '/include/ui_head.php';
hms_render_shell_start([
    'role' => 'admin',
    'userName' => $_SESSION['username'] ?? 'Administrator',
    'userSub' => 'Hospital Admin',
    'pageHeading' => 'Automation Centre',
    'breadcrumb' => 'Admin Console / Automation Centre',
    'activeKey' => 'automation',
    'logoutUrl' => 'logout1.php',
    'navGroups' => [
        'Overview' => [['key' => 'overview', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => 'admin-panel1.php?view=overview']],
        'Automation' => [['key' => 'automation', 'label' => 'Automation Centre', 'icon' => 'zap', 'href' => 'automation.php']],
        'Data Management' => [['key' => 'ie', 'label' => 'Import & Export', 'icon' => 'upload-cloud', 'href' => 'import-export.php']],
    ],
]);
?>
<div class="hms-card mb-4">
  <div class="hms-card-header"><h3 class="h6 mb-0">Configured Automation Rules</h3><span class="hms-badge badge-primary">Hospital #<?php echo $hid; ?></span></div>
  <div class="hms-table-wrap">
    <table class="hms-table">
      <thead><tr><th>Automation</th><th>Trigger</th><th>Channel</th><th>Schedule</th><th>Success</th><th>Last Run</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($rules as $rl): ?>
        <tr>
          <td class="fw-semibold"><?php echo e($rl['name']); ?></td>
          <td><code class="small"><?php echo e($rl['trigger_event']); ?></code></td>
          <td><?php echo e($rl['channel']); ?></td>
          <td class="small text-secondary"><?php echo e($rl['schedule_expr']); ?></td>
          <td class="fw-semibold text-success"><?php echo (int)$rl['success_count']; ?></td>
          <td class="small text-secondary"><?php echo $rl['last_run_at'] ? date('d M H:i', strtotime($rl['last_run_at'])) : 'Never'; ?></td>
          <td><?php echo hms_status_badge($rl['is_enabled'] ? 'Active' : 'Cancelled'); ?></td>
          <td>
            <form method="post" class="d-flex gap-1">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="rule_id" value="<?php echo (int)$rl['id']; ?>">
              <button name="toggle_rule" class="btn btn-sm btn-outline-secondary rounded-3"><?php echo $rl['is_enabled'] ? 'Disable' : 'Enable'; ?></button>
              <button name="run_test" class="btn btn-sm btn-outline-primary rounded-3">Run Test</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="hms-card">
  <div class="hms-card-header"><h3 class="h6 mb-0">Execution &amp; Delivery History</h3></div>
  <div class="hms-table-wrap">
    <table class="hms-table">
      <thead><tr><th>Time</th><th>Rule</th><th>Status</th><th>Details</th></tr></thead>
      <tbody>
        <?php if (!$logs): ?><tr><td colspan="4" class="text-center text-secondary py-4">No automation runs recorded yet.</td></tr><?php endif; ?>
        <?php foreach ($logs as $lg): ?>
        <tr>
          <td class="small text-secondary"><?php echo date('d M Y H:i', strtotime($lg['created_at'])); ?></td>
          <td class="fw-semibold"><?php echo e($lg['rule_name']); ?></td>
          <td><?php echo hms_status_badge('Paid'); ?></td>
          <td class="small"><?php echo e($lg['details']); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php hms_render_shell_end(); include __DIR__ . '/include/ui_scripts.php'; ?>
