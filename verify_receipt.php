<?php
// Public Document Authenticity Verification Endpoint (No PII exposed)
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/pdf_receipt.php';

$ref = trim($_GET['ref'] ?? '');
$st = strtoupper(trim($_GET['st'] ?? ''));
$dt = trim($_GET['dt'] ?? '');
$sig = trim($_GET['sig'] ?? '');

$valid = false;
if ($ref !== '' && $st !== '' && $dt !== '' && strlen($sig) === 24) {
    $expected = hms_verify_token($ref, $st, $dt);
    $valid = hash_equals($expected, $sig);
}

$pageTitle = 'Verify Document — Global Hospitals';
include __DIR__ . '/include/ui_head.php';
?>
<div class="min-vh-100 d-flex align-items-center justify-content-center p-3" style="background:var(--hms-bg);">
  <div class="hms-card p-4 p-md-5 text-center" style="max-width:460px;width:100%;">
    <?php if ($valid): ?>
      <div class="hms-icon-box mx-auto mb-3" style="width:64px;height:64px;border-radius:50%;background:var(--hms-success-soft);color:var(--hms-success);">
        <i data-lucide="shield-check" class="icon-xl"></i>
      </div>
      <h1 class="h4 mb-1">Verified Authentic Document</h1>
      <p class="text-secondary small mb-4">This billing document matches a signed record issued by Global Hospitals.</p>
      <div class="p-3 rounded-3 text-start small mb-4" style="background:var(--hms-surface-alt);">
        <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Document Ref</span><span class="fw-bold"><?php echo e($ref); ?></span></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Payment Status</span><span><?php echo hms_status_badge(ucfirst(strtolower($st))); ?></span></div>
        <div class="d-flex justify-content-between"><span class="text-secondary">Issue Date</span><span class="fw-semibold"><?php echo e($dt); ?></span></div>
      </div>
    <?php else: ?>
      <div class="hms-icon-box mx-auto mb-3" style="width:64px;height:64px;border-radius:50%;background:var(--hms-danger-soft);color:var(--hms-danger);">
        <i data-lucide="shield-alert" class="icon-xl"></i>
      </div>
      <h1 class="h4 mb-1">Unable to Verify Document</h1>
      <p class="text-secondary small mb-4">The verification token is invalid or incomplete.</p>
    <?php endif; ?>
    <a href="index.php" class="btn-hms btn-hms-primary btn-hms-sm">Return to Global Hospitals</a>
  </div>
</div>
<?php include __DIR__ . '/include/ui_scripts.php'; ?>
