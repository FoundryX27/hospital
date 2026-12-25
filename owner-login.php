<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/saas_core.php';
hms_ensure_saas($con);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['owner_sub'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Invalid request token.');
        header('Location: owner-login.php');
        exit;
    }
    $user = trim($_POST['username'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    $st = $con->prepare('SELECT * FROM platform_owners WHERE username = ? OR email = ? LIMIT 1');
    $st->bind_param('ss', $user, $user); $st->execute();
    $row = $st->get_result()->fetch_assoc(); $st->close();

    if ($row && password_verify($pass, $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['role'] = 'owner';
        $_SESSION['owner_id'] = (int)$row['id'];
        $_SESSION['owner_name'] = $row['full_name'];
        unset($_SESSION['pid'], $_SESSION['dname']);
        set_flash('success', 'Welcome Owner', 'Signed in to FoundryX Platform Owner Console.');
        header('Location: owner-dashboard.php');
        exit;
    }
    set_flash('error', 'Invalid Credentials', 'Owner username or password is incorrect.');
    header('Location: owner-login.php');
    exit;
}

$pageTitle = 'foundryX Owner Login — Smarter Healthcare. Seamless Automation.';
include __DIR__ . '/include/ui_head.php';
?>
<div class="hms-auth-wrap">
  <div class="hms-auth-left">
    <a href="foundryx.php" class="d-inline-flex align-items-center gap-2 text-white fw-bold fs-5">
      <img src="assets/brand/foundryx-mark.png" alt="foundryX" style="width:36px;height:36px;object-fit:contain;">
      <span>foundry<span style="color:#00BFA5;">X</span></span>
    </a>
    <div class="my-auto py-5" style="max-width:440px;">
      <span class="badge rounded-pill mb-3 px-3 py-2" style="background:rgba(255,255,255,0.14);color:#E0F2FE;">Platform Owner Portal</span>
      <h1 class="display-6 fw-bold text-white mb-3">foundryX Control Plane</h1>
      <p style="color:#CBD5E1;">Manage subscribed hospitals, revenue metrics, plans, and incoming demo enquiries—isolated from private patient medical records.</p>
    </div>
    <div class="small" style="color:#94A3B8;"><a href="foundryx.php" class="text-white text-decoration-underline">Back to foundryX Website</a></div>
  </div>
  <div class="hms-auth-right">
    <div class="hms-auth-card">
      <h2 class="h4 mb-1">Owner Sign In</h2>
      <p class="small text-secondary mb-4">Authorized FoundryX platform administrators only.</p>
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-3">
          <label class="form-label">Owner Username or Email</label>
          <input type="text" name="username" class="form-control" placeholder="foundryx" required>
        </div>
        <div class="mb-4">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" placeholder="Enter password" required>
        </div>
        <button type="submit" name="owner_sub" class="btn-hms btn-hms-primary w-100 btn-hms-lg">Sign In to Owner Console</button>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/include/ui_scripts.php'; ?>
