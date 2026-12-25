<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/saas_core.php';
hms_ensure_saas($con);

$plans = $con->query('SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY monthly_price ASC')->fetch_all(MYSQLI_ASSOC);
$addons = $con->query('SELECT * FROM subscription_addons WHERE is_active = 1 ORDER BY id ASC')->fetch_all(MYSQLI_ASSOC);
$selectedCode = $_GET['plan'] ?? 'growth';
$selectedCycle = ($_GET['cycle'] ?? 'monthly') === 'annual' ? 'annual' : 'monthly';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_hospital'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Please refresh and try again.');
        header('Location: hospital-register.php');
        exit;
    }

    $hName = trim($_POST['hospital_name'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $adminUser = trim($_POST['admin_username'] ?? '');
    $adminPass = (string)($_POST['admin_password'] ?? '');
    $planCode = trim($_POST['plan_code'] ?? 'growth');
    $cycle = ($_POST['billing_cycle'] ?? 'monthly') === 'annual' ? 'annual' : 'monthly';
    $maintMethod = ($_POST['maint_method'] ?? 'annual_upfront') === 'monthly_recurring' ? 'monthly_recurring' : 'annual_upfront';
    $addonCodes = is_array($_POST['addons'] ?? null) ? $_POST['addons'] : [];
    $includeSetup = !empty($_POST['include_setup']);

    if ($hName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($adminUser) < 3 || strlen($adminPass) < 6) {
        set_flash('error', 'Invalid Details', 'Provide hospital name, valid email, admin username (3+ chars), and password (6+ chars).');
        header('Location: hospital-register.php');
        exit;
    }

    // ALL checkout totals calculated strictly on the server in integer paise!
    $calc = hms_calc_checkout($con, $planCode, $cycle, $maintMethod, $addonCodes, $includeSetup);
    $plan = $calc['plan'];
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $hName), '-')) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    $code = 'HOSP-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    $planId = (int)$plan['id'];
    $amountInr = round($calc['payable_now_paise'] / 100, 2);

    $con->begin_transaction();
    try {
        $hs = $con->prepare("INSERT INTO hospitals (code, name, slug, email, phone, city, plan_id, status, onboarding_step) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending Payment', 1)");
        $hs->bind_param('ssssssi', $code, $hName, $slug, $email, $phone, $city, $planId);
        $hs->execute();
        $hospId = (int)$hs->insert_id;
        $hs->close();

        $hash = password_hash($adminPass, PASSWORD_DEFAULT);
        $as = $con->prepare('INSERT INTO admintb (username, password, hospital_id) VALUES (?, ?, ?)');
        $as->bind_param('ssi', $adminUser, $hash, $hospId);
        $as->execute();
        $as->close();

        $orderRef = 'order_pending_' . bin2hex(random_bytes(6));
        $ss = $con->prepare("INSERT INTO hospital_subscriptions (hospital_id, plan_id, billing_cycle, amount, base_amount_paise, maintenance_amount_paise, addon_amount_paise, setup_amount_paise, total_amount_paise, maintenance_mode, status, razorpay_order_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
        $ss->bind_param('iisdiiiiiss', $hospId, $planId, $cycle, $amountInr, $calc['base_paise'], $calc['maintenance_upfront_paise'], $calc['addon_paise'], $calc['setup_paise'], $calc['payable_now_paise'], $calc['maintenance_mode'], $orderRef);
        $ss->execute();
        $subId = (int)$ss->insert_id;
        $ss->close();

        // Separate mandatory maintenance subscription record for Annual plans
        if ($cycle === 'annual') {
            $ms = $con->prepare("INSERT INTO maintenance_subscriptions (hospital_id, subscription_id, billing_method, monthly_amount_paise, annual_amount_paise, status, next_payment_date) VALUES (?, ?, ?, ?, ?, 'pending', DATE_ADD(CURDATE(), INTERVAL 1 MONTH))");
            $ms->bind_param('iisii', $hospId, $subId, $maintMethod, $calc['maintenance_monthly_paise'], $calc['maintenance_annual_paise']);
            $ms->execute();
            $ms->close();
        }

        $con->commit();
        hms_log_tenant_audit($con, $hospId, 'system', $adminUser, 'HOSPITAL_REGISTERED', "Created {$code} on {$plan['name']} ({$cycle}), Payable Now: " . hms_paise_inr($calc['payable_now_paise']));
        set_flash('success', 'Order Created', "Hospital {$code} registered. Server total: " . hms_paise_inr($calc['payable_now_paise']) . ". Awaiting Razorpay verification.");
        header('Location: owner-login.php');
        exit;
    } catch (Throwable $e) {
        $con->rollback();
        set_flash('error', 'Registration Failed', 'Admin username or email may already be registered.');
        header('Location: hospital-register.php');
        exit;
    }
}

$pageTitle = 'Register & Checkout — foundryX';
include __DIR__ . '/include/ui_head.php';
?>
<div class="hms-auth-wrap">
  <div class="hms-auth-left">
    <a href="foundryx.php" class="d-inline-flex align-items-center gap-2 text-white fw-bold fs-5">
      <img src="assets/brand/foundryx-mark.png" alt="foundryX" style="width:36px;height:36px;object-fit:contain;">
      <span>foundry<span style="color:#00BFA5;">X</span></span>
    </a>
    <div class="my-auto py-5" style="max-width:440px;">
      <h1 class="display-6 fw-bold text-white mb-3">Transparent SaaS Checkout</h1>
      <p style="color:#CBD5E1;">All pricing, add-ons, and mandatory annual maintenance (₹999/mo = ₹11,988/yr on annual plans only) are verified strictly on the server in integer paise.</p>
    </div>
    <div class="small" style="color:#94A3B8;"><a href="foundryx.php#pricing" class="text-white text-decoration-underline">Back to Pricing</a></div>
  </div>

  <div class="hms-auth-right">
    <div class="hms-auth-card" style="max-width:560px;">
      <h2 class="h4 mb-1">Hospital Registration &amp; Plan Order</h2>
      <p class="small text-secondary mb-3">Paid accounts activate strictly after server-side Razorpay verification.</p>
      <form method="post" id="regCheckoutForm">
        <?php echo csrf_field(); ?>
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Hospital Name *</label><input type="text" name="hospital_name" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Official Email *</label><input type="email" name="email" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">City</label><input type="text" name="city" class="form-control"></div>
          <div class="col-md-6">
            <label class="form-label">Subscription Plan</label>
            <select name="plan_code" id="coPlan" class="form-select">
              <?php foreach ($plans as $pl): ?>
                <option value="<?php echo e($pl['code']); ?>" data-m="<?php echo (int)$pl['monthly_price']; ?>" data-a="<?php echo (int)$pl['annual_price']; ?>" <?php echo $pl['code'] === $selectedCode ? 'selected' : ''; ?>>
                  <?php echo e($pl['name']); ?> (₹<?php echo number_format((float)$pl['monthly_price'], 0); ?>/mo)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Billing Cycle</label>
            <select name="billing_cycle" id="coCycle" class="form-select">
              <option value="monthly" <?php echo $selectedCycle === 'monthly' ? 'selected' : ''; ?>>Monthly (₹0 Maintenance)</option>
              <option value="annual" <?php echo $selectedCycle === 'annual' ? 'selected' : ''; ?>>Annual (+ ₹11,988 Maintenance)</option>
            </select>
          </div>
          <div class="col-12 d-none" id="maintMethodWrap">
            <label class="form-label small">Maintenance Billing Option (Annual Plans Only)</label>
            <select name="maint_method" id="coMaintMode" class="form-select form-select-sm">
              <option value="annual_upfront">Option A — Collect Annual Maintenance Upfront (₹11,988) [Default]</option>
              <option value="monthly_recurring">Option B — Annual Base Upfront + ₹999/mo Recurring Maintenance</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-check small">
              <input type="checkbox" class="form-check-input" name="include_setup" id="coSetup" value="1">
              <span class="form-check-label">Include optional one-time assisted setup package</span>
            </label>
          </div>
          <div class="col-md-6"><label class="form-label">Admin Username *</label><input type="text" name="admin_username" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Admin Password *</label><input type="password" name="admin_password" class="form-control" minlength="6" required></div>

          <div class="col-12">
            <div class="p-3 rounded-3 small" style="background:var(--hms-surface-alt);border:1px solid var(--hms-border);">
              <div class="d-flex justify-content-between mb-1"><span>Base Subscription</span><strong id="coBase">₹5,999</strong></div>
              <div class="d-flex justify-content-between mb-1"><span>Maintenance Due Now</span><strong id="coMaint">₹0</strong></div>
              <div class="d-flex justify-content-between mb-2"><span>One-Time Setup</span><strong id="coSetupCost">₹0</strong></div>
              <div class="d-flex justify-content-between pt-2 border-top fw-bold fs-6" style="border-color:var(--hms-border)!important;">
                <span>Payable Now (Excl. Tax)</span><span class="text-primary" id="coTotal">₹5,999</span>
              </div>
            </div>
          </div>
          <div class="col-12"><button type="submit" id="rzpPayBtn" name="register_hospital" class="btn-hms btn-hms-primary w-100 btn-hms-lg">Pay with Razorpay &amp; Activate Hospital</button></div>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function(){
  var setups = { starter:4999, growth:9999, professional:19999, enterprise:39999 };
  function fmt(n){ return '₹' + Number(n).toLocaleString('en-IN'); }
  function upd(){
    var sel = document.getElementById('coPlan');
    var opt = sel.options[sel.selectedIndex];
    var cyc = document.getElementById('coCycle').value;
    var mm = document.getElementById('coMaintMode').value;
    document.getElementById('maintMethodWrap').classList.toggle('d-none', cyc !== 'annual');
    var base = cyc === 'annual' ? +opt.getAttribute('data-a') : +opt.getAttribute('data-m');
    var maint = (cyc === 'annual' && mm === 'annual_upfront') ? 11988 : 0;
    var setup = document.getElementById('coSetup').checked ? (setups[sel.value] || 0) : 0;
    document.getElementById('coBase').textContent = fmt(base);
    document.getElementById('coMaint').textContent = fmt(maint);
    document.getElementById('coSetupCost').textContent = fmt(setup);
    document.getElementById('coTotal').textContent = fmt(base + maint + setup);
  }
  ['coPlan','coCycle','coMaintMode','coSetup'].forEach(function(id){ document.getElementById(id).addEventListener('change', upd); });
  upd();

  // Real Razorpay Checkout + Server-Side Order Creation & HMAC Signature Verification
  var form = document.getElementById('regCheckoutForm');
  var btn = document.getElementById('rzpPayBtn');
  form.addEventListener('submit', async function(e){
    e.preventDefault();
    btn.disabled = true;
    btn.textContent = 'Creating Razorpay Order...';
    try {
      var fd = new FormData(form);
      var res = await fetch('api/payments/create-order.php', { method: 'POST', body: fd });
      var order = await res.json();
      if (!order.ok) {
        if (window.Swal) Swal.fire('Order Error', order.error, 'error');
        btn.disabled = false; btn.textContent = 'Pay with Razorpay & Activate Hospital';
        return;
      }

      var rzp = new Razorpay({
        key: order.key_id,
        amount: order.amount,
        currency: order.currency,
        name: 'foundryX',
        description: order.plan_name + ' Plan — ' + order.hospital_name,
        order_id: order.order_id,
        prefill: { name: order.hospital_name, email: order.email, contact: order.phone },
        theme: { color: '#155DFC' },
        handler: async function(response) {
          btn.textContent = 'Verifying Payment...';
          var vfd = new FormData();
          vfd.append('csrf_token', form.querySelector('[name=csrf_token]').value);
          vfd.append('razorpay_order_id', response.razorpay_order_id);
          vfd.append('razorpay_payment_id', response.razorpay_payment_id);
          vfd.append('razorpay_signature', response.razorpay_signature);
          var vr = await fetch('api/payments/verify-payment.php', { method: 'POST', body: vfd });
          var vd = await vr.json();
          if (vd.ok) {
            if (window.Swal) {
              Swal.fire('Subscription Activated!', 'Payment verified (' + vd.payment_id + '). Redirecting to login...', 'success').then(function(){
                window.location.href = vd.redirect;
              });
            } else {
              window.location.href = vd.redirect;
            }
          } else {
            if (window.Swal) Swal.fire('Verification Failed', vd.error, 'error');
            btn.disabled = false; btn.textContent = 'Pay with Razorpay & Activate Hospital';
          }
        },
        modal: {
          ondismiss: function() {
            btn.disabled = false; btn.textContent = 'Pay with Razorpay & Activate Hospital';
          }
        }
      });
      rzp.on('payment.failed', function(resp){
        if (window.Swal) Swal.fire('Payment Failed', (resp.error && resp.error.description) || 'Transaction cancelled.', 'error');
        btn.disabled = false; btn.textContent = 'Pay with Razorpay & Activate Hospital';
      });
      rzp.open();
    } catch (err) {
      if (window.Swal) Swal.fire('Network Error', 'Unable to initiate Razorpay checkout.', 'error');
      btn.disabled = false; btn.textContent = 'Pay with Razorpay & Activate Hospital';
    }
  });
})();
</script>
<?php include __DIR__ . '/include/ui_scripts.php'; ?>
