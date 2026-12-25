<?php
require_once __DIR__ . '/include/bootstrap.php';
require_role('doctor');

$doctor = $_SESSION['dname'];
$appId = (int)($_GET['ID'] ?? $_POST['ID'] ?? 0);

// Load appointment strictly belonging to this doctor
$stmt = $con->prepare('SELECT * FROM appointmenttb WHERE ID = ? AND LOWER(doctor) = LOWER(?) LIMIT 1');
$stmt->bind_param('is', $appId, $doctor);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$app) {
    set_flash('error', 'Unauthorized', 'Appointment not found or not assigned to you.');
    header('Location: doctor-panel.php?view=appointments');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_pres'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security Check Failed', 'Invalid request token.');
        header('Location: prescribe.php?ID=' . $appId);
        exit;
    }

    $symptoms = trim($_POST['symptoms'] ?? '');
    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $allergy = trim($_POST['allergy'] ?? 'None');
    $notes = trim($_POST['notes'] ?? '');
    $followUp = trim($_POST['follow_up_date'] ?? '') ?: null;

    $medNames = $_POST['med_name'] ?? [];
    $medDoses = $_POST['med_dosage'] ?? [];
    $medFreqs = $_POST['med_freq'] ?? [];
    $medDurs  = $_POST['med_duration'] ?? [];
    $medInsts = $_POST['med_instruction'] ?? [];

    $medicines = [];
    $summaryLines = [];
    for ($i = 0; $i < count($medNames); $i++) {
        $n = trim($medNames[$i] ?? '');
        if ($n === '') continue;
        $d = trim($medDoses[$i] ?? '');
        $f = trim($medFreqs[$i] ?? '');
        $du = trim($medDurs[$i] ?? '');
        $ins = trim($medInsts[$i] ?? '');
        $medicines[] = ['name' => $n, 'dosage' => $d, 'frequency' => $f, 'duration' => $du, 'instructions' => $ins];
        $summaryLines[] = trim("$n ($d) - $f for $du" . ($ins ? " [$ins]" : ''));
    }

    $medJson = json_encode($medicines);
    $presText = implode("\n", $summaryLines);
    if ($presText === '') $presText = trim($_POST['notes'] ?? 'See consultation notes.');

    $pid = (int)$app['pid'];
    $fname = $app['fname'];
    $lname = $app['lname'];
    $appdate = $app['appdate'];
    $apptime = $app['apptime'];

    $ins = $con->prepare('INSERT INTO prestb (doctor, pid, ID, fname, lname, appdate, apptime, disease, allergy, prescription, symptoms, diagnosis, medicines_json, notes, follow_up_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $ins->bind_param('siissssssssssss', $doctor, $pid, $appId, $fname, $lname, $appdate, $apptime, $diagnosis, $allergy, $presText, $symptoms, $diagnosis, $medJson, $notes, $followUp);

    if ($ins->execute()) {
        $ins->close();
        $upd = $con->prepare("UPDATE appointmenttb SET approval_status = 'Completed' WHERE ID = ?");
        $upd->bind_param('i', $appId);
        $upd->execute();
        $upd->close();
        set_flash('success', 'Prescription Saved', 'Digital prescription issued and appointment marked completed.');
        header('Location: doctor-panel.php?view=prescriptions');
        exit;
    }
    $ins->close();
    set_flash('error', 'Error', 'Unable to save prescription.');
}

$pageTitle = 'Create Prescription — Global Hospitals';
include __DIR__ . '/include/ui_head.php';

hms_render_shell_start([
    'role' => 'doctor',
    'userName' => 'Dr. ' . $doctor,
    'userSub' => $_SESSION['dspec'] ?? 'Physician',
    'pageHeading' => 'Prescription Editor',
    'breadcrumb' => 'Doctor Portal / Appointments / Prescribe #' . $appId,
    'activeKey' => 'appointments',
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

<div class="hms-card mb-4">
  <div class="hms-card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-3">
      <div class="hms-avatar hms-avatar-lg"><?php echo e(hms_initials($app['fname'] . ' ' . $app['lname'])); ?></div>
      <div>
        <h2 class="h5 mb-1"><?php echo e($app['fname'] . ' ' . $app['lname']); ?></h2>
        <div class="small text-secondary">Appointment #<?php echo (int)$app['ID']; ?> &bull; <?php echo hms_format_date($app['appdate']); ?> at <?php echo hms_format_time($app['apptime']); ?> &bull; <?php echo e($app['contact']); ?></div>
      </div>
    </div>
    <a href="doctor-panel.php?view=appointments" class="btn-hms btn-hms-outline btn-hms-sm">
      <i data-lucide="arrow-left" class="icon-xs"></i>Back to Appointments
    </a>
  </div>
</div>

<form method="post" class="hms-card">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="ID" value="<?php echo $appId; ?>">
  <div class="hms-card-header">
    <h3 class="h6 mb-0">Clinical Notes &amp; Medications</h3>
    <button type="button" class="btn-hms btn-hms-outline btn-hms-sm" id="addMedRow">
      <i data-lucide="plus" class="icon-xs"></i>Add Medicine
    </button>
  </div>
  <div class="hms-card-body">
    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <label class="form-label">Symptoms</label>
        <textarea name="symptoms" rows="2" class="form-control" placeholder="e.g. Fever, mild cough, fatigue"></textarea>
      </div>
      <div class="col-md-6">
        <label class="form-label">Diagnosis *</label>
        <textarea name="diagnosis" rows="2" class="form-control" placeholder="e.g. Viral Upper Respiratory Infection" required></textarea>
      </div>
      <div class="col-md-6">
        <label class="form-label">Known Allergies</label>
        <input type="text" name="allergy" class="form-control" value="None" placeholder="e.g. Penicillin, Dust, None">
      </div>
      <div class="col-md-6">
        <label class="form-label">Follow-up Date</label>
        <input type="date" name="follow_up_date" class="form-control" min="<?php echo date('Y-m-d'); ?>">
      </div>
    </div>

    <div class="fw-bold small text-uppercase text-secondary mb-2">Medications</div>
    <div id="medRows" class="d-flex flex-column gap-2 mb-4">
      <div class="row g-2 align-items-end med-row p-3 rounded-3 border" style="background:var(--hms-surface-alt);border-color:var(--hms-border)!important;">
        <div class="col-md-3"><label class="form-label small">Medicine Name *</label><input type="text" name="med_name[]" class="form-control form-control-sm" placeholder="Paracetamol" required></div>
        <div class="col-md-2"><label class="form-label small">Dosage</label><input type="text" name="med_dosage[]" class="form-control form-control-sm" placeholder="500 mg"></div>
        <div class="col-md-2"><label class="form-label small">Frequency</label><input type="text" name="med_freq[]" class="form-control form-control-sm" placeholder="1-0-1"></div>
        <div class="col-md-2"><label class="form-label small">Duration</label><input type="text" name="med_duration[]" class="form-control form-control-sm" placeholder="5 days"></div>
        <div class="col-md-2"><label class="form-label small">Instructions</label><input type="text" name="med_instruction[]" class="form-control form-control-sm" placeholder="After meals"></div>
        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-med"><i data-lucide="trash-2" class="icon-xs"></i></button></div>
      </div>
    </div>

    <div class="mb-4">
      <label class="form-label">Additional Notes &amp; Lifestyle Advice</label>
      <textarea name="notes" rows="3" class="form-control" placeholder="Rest, hydration, emergency signs to watch for..."></textarea>
    </div>

    <div class="d-flex gap-2">
      <button type="submit" name="save_pres" class="btn-hms btn-hms-primary"><i data-lucide="save" class="icon-sm"></i>Save Prescription</button>
      <a href="receipt.php?ID=<?php echo $appId; ?>" target="_blank" class="btn-hms btn-hms-outline"><i data-lucide="file-down" class="icon-sm"></i>Preview PDF</a>
    </div>
  </div>
</form>

<script>
document.getElementById('addMedRow').addEventListener('click', function(){
  var wrap = document.getElementById('medRows');
  var row = document.createElement('div');
  row.className = 'row g-2 align-items-end med-row p-3 rounded-3 border';
  row.style.cssText = 'background:var(--hms-surface-alt);border-color:var(--hms-border)!important;';
  row.innerHTML =
    '<div class="col-md-3"><label class="form-label small">Medicine Name</label><input type="text" name="med_name[]" class="form-control form-control-sm" placeholder="Medicine"></div>' +
    '<div class="col-md-2"><label class="form-label small">Dosage</label><input type="text" name="med_dosage[]" class="form-control form-control-sm" placeholder="Dose"></div>' +
    '<div class="col-md-2"><label class="form-label small">Frequency</label><input type="text" name="med_freq[]" class="form-control form-control-sm" placeholder="1-0-1"></div>' +
    '<div class="col-md-2"><label class="form-label small">Duration</label><input type="text" name="med_duration[]" class="form-control form-control-sm" placeholder="5 days"></div>' +
    '<div class="col-md-2"><label class="form-label small">Instructions</label><input type="text" name="med_instruction[]" class="form-control form-control-sm" placeholder="After meals"></div>' +
    '<div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-med"><i data-lucide="trash-2" class="icon-xs"></i></button></div>';
  wrap.appendChild(row);
  if (window.hmsInitIcons) window.hmsInitIcons();
});
document.getElementById('medRows').addEventListener('click', function(e){
  var btn = e.target.closest('.remove-med');
  if (!btn) return;
  var rows = document.querySelectorAll('.med-row');
  if (rows.length > 1) btn.closest('.med-row').remove();
});
</script>

<?php
hms_render_shell_end();
include __DIR__ . '/include/ui_scripts.php';
?>
