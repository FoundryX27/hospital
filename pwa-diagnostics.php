<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/mail_service.php';
if (!in_array(current_role(), ['admin', 'owner'], true)) {
    set_flash('warning', 'Admin Required', 'Sign in as Administrator or Owner to view PWA diagnostics.');
    header('Location: index1.php?tab=admin');
    exit;
}

$apps = ['admin', 'doctor', 'patient'];
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$fbOk = (fx_env('FIREBASE_PROJECT_ID') !== '' && fx_env('FIREBASE_VAPID_PUBLIC_KEY') !== '');

$pageTitle = 'PWA Diagnostics Centre — foundryX';
include __DIR__ . '/include/ui_head.php';
hms_render_shell_start([
    'role' => 'admin',
    'userName' => $_SESSION['username'] ?? ($_SESSION['owner_name'] ?? 'Admin'),
    'userSub' => 'PWA Diagnostics',
    'pageHeading' => 'PWA Diagnostics Centre',
    'breadcrumb' => 'System / PWA Diagnostics',
    'activeKey' => 'pwa-diag',
    'logoutUrl' => 'logout1.php',
    'navGroups' => [
        'Overview' => [['key' => 'overview', 'label' => 'Admin Dashboard', 'icon' => 'layout-dashboard', 'href' => 'admin-panel1.php']],
        'PWA' => [
            ['key' => 'pwa-diag', 'label' => 'PWA Diagnostics', 'icon' => 'smartphone', 'href' => 'pwa-diagnostics.php'],
            ['key' => 'dl', 'label' => 'Download App Centre', 'icon' => 'download', 'href' => 'download-app/'],
        ],
    ],
]);
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">HTTPS Status</div><div class="hms-stat-val fs-5 <?php echo $isHttps ? 'text-success' : 'text-warning'; ?>"><?php echo $isHttps ? 'Enabled' : 'Local HTTP'; ?></div></div></div>
  <div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">Role Apps</div><div class="hms-stat-val">3</div></div></div>
  <div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">Firebase Push</div><div class="hms-stat-val fs-5 <?php echo $fbOk ? 'text-success' : 'text-warning'; ?>"><?php echo $fbOk ? 'Configured' : 'Pending Env'; ?></div></div></div>
  <div class="col-6 col-md-3"><div class="hms-stat-card"><div class="hms-stat-label">Cache Version</div><div class="hms-stat-val fs-5">v1.0.0</div></div></div>
</div>

<div class="hms-card">
  <div class="hms-card-header"><h3 class="h6 mb-0">Role-Based PWA Health Matrix</h3><a href="/hms/download-app/" class="btn-hms btn-hms-outline btn-hms-sm">Open Download Centre</a></div>
  <div class="hms-table-wrap">
    <table class="hms-table">
      <thead><tr><th>Application</th><th>Manifest</th><th>Service Worker</th><th>Icons</th><th>Launch URL</th></tr></thead>
      <tbody>
        <?php foreach ($apps as $a):
          $mOk = is_file(__DIR__ . "/$a/manifest.webmanifest");
          $sOk = is_file(__DIR__ . "/$a/sw.js");
          $iOk = is_file(__DIR__ . "/assets/pwa/icons/$a/icon-192.png");
        ?>
        <tr>
          <td class="fw-semibold">foundryX <?php echo ucfirst($a); ?></td>
          <td><span class="hms-badge <?php echo $mOk ? 'badge-success' : 'badge-danger'; ?>"><?php echo $mOk ? 'Valid' : 'Missing'; ?></span></td>
          <td><span class="hms-badge <?php echo $sOk ? 'badge-success' : 'badge-danger'; ?>"><?php echo $sOk ? 'Ready' : 'Missing'; ?></span></td>
          <td><span class="hms-badge <?php echo $iOk ? 'badge-success' : 'badge-danger'; ?>"><?php echo $iOk ? '192/512/Maskable' : 'Missing'; ?></span></td>
          <td><a href="/hms/<?php echo $a; ?>/" class="small fw-semibold text-primary">/hms/<?php echo $a; ?>/</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php hms_render_shell_end(); include __DIR__ . '/include/ui_scripts.php'; ?>
