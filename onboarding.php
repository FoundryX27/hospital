<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/saas_core.php';
require_role('admin');
hms_ensure_saas($con);

$hid = current_hospital_id();
$hosp = current_hospital($con);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_onboarding'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $step = min(10, max(1, (int)($_POST['step'] ?? 1)));
        $name = trim($_POST['name'] ?? $hosp['name']);
        $phone = trim($_POST['phone'] ?? $hosp['phone']);
        $address = trim($_POST['address'] ?? $hosp['address']);
        $city = trim($_POST['city'] ?? $hosp['city']);
        $done = !empty($_POST['finish']) ? 1 : 0;
        $st = $con->prepare('UPDATE hospitals SET name = ?, phone = ?, address = ?, city = ?, onboarding_step = ?, onboarding_completed = ? WHERE id = ?');
        $st->bind_param('ssssiii', $name, $phone, $address, $city, $step, $done, $hid);
        $st->execute();
        $st->close();
        set_flash('success', $done ? 'Setup Complete' : 'Progress Saved', $done ? 'Your hospital workspace is ready!' : 'Onboarding progress saved.');
        header('Location: ' . ($done ? 'admin-panel1.php' : 'onboarding.php'));
        exit;
    }
}

$pageTitle = 'Hospital Onboarding Wizard — foundryX';
include __DIR__ . '/include/ui_head.php';
hms_render_shell_start([
    'role' => 'admin',
    'userName' => $_SESSION['username'] ?? 'Administrator',
    'userSub' => $hosp['name'] ?? 'Hospital',
    'pageHeading' => 'Hospital Setup Wizard',
    'breadcrumb' => 'Onboarding',
    'activeKey' => 'onboarding',
    'logoutUrl' => 'logout1.php',
    'navGroups' => [
        'Setup' => [
            ['key' => 'overview', 'label' => 'Admin Dashboard', 'icon' => 'layout-dashboard', 'href' => 'admin-panel1.php'],
            ['key' => 'onboarding', 'label' => 'Setup Wizard', 'icon' => 'rocket', 'href' => 'onboarding.php'],
            ['key' => 'import', 'label' => 'Bulk Import Doctors', 'icon' => 'upload-cloud', 'href' => 'import-export.php?tab=import&module=doctors'],
        ],
    ],
]);
?>
<div class="hms-card" style="max-width:760px;">
  <div class="hms-card-header">
    <div>
      <h2 class="h6 mb-0">Hospital Onboarding Checklist</h2>
      <div class="small text-secondary">Tenant: <strong><?php echo e($hosp['code'] ?? 'HOSP-0001'); ?></strong> &bull; Plan: <strong><?php echo e($hosp['plan_name'] ?? 'Professional'); ?></strong></div>
    </div>
    <span class="hms-badge badge-primary">Step <?php echo (int)($hosp['onboarding_step'] ?? 1); ?> / 10</span>
  </div>
  <div class="hms-card-body">
    <form method="post">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="step" value="10">
      <div class="row g-3 mb-4">
        <div class="col-md-6"><label class="form-label">Hospital Name</label><input type="text" name="name" value="<?php echo e($hosp['name'] ?? ''); ?>" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Contact Phone</label><input type="tel" name="phone" value="<?php echo e($hosp['phone'] ?? ''); ?>" class="form-control"></div>
        <div class="col-md-8"><label class="form-label">Street Address</label><input type="text" name="address" value="<?php echo e($hosp['address'] ?? ''); ?>" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">City</label><input type="text" name="city" value="<?php echo e($hosp['city'] ?? ''); ?>" class="form-control"></div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button type="submit" name="save_onboarding" value="1" class="btn-hms btn-hms-outline">Save Progress</button>
        <a href="import-export.php?tab=import&module=doctors" class="btn-hms btn-hms-teal"><i data-lucide="upload" class="icon-xs"></i>Bulk Import Doctors</a>
        <button type="submit" name="save_onboarding" value="1" onclick="this.form.insertAdjacentHTML('beforeend','<input type=hidden name=finish value=1>')" class="btn-hms btn-hms-primary ms-auto">Complete &amp; Launch Dashboard</button>
      </div>
    </form>
  </div>
</div>
<?php hms_render_shell_end(); include __DIR__ . '/include/ui_scripts.php'; ?>
