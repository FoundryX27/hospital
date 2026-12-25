<?php
require_once __DIR__ . '/include/bootstrap.php';
require_once __DIR__ . '/include/import_engine.php';
require_role('admin');
hms_ensure_import_tables($con);

$tab = $_GET['tab'] ?? 'dashboard';
$validTabs = ['dashboard', 'import', 'export', 'history', 'templates'];
if (!in_array($tab, $validTabs, true)) $tab = 'dashboard';

$modules = hms_import_modules();
$preModule = isset($modules[$_GET['module'] ?? '']) ? $_GET['module'] : 'doctors';

// Real DB statistics for Import Dashboard
$stats = $con->query("SELECT
    COUNT(*) AS total_jobs,
    COALESCE(SUM(inserted_rows + updated_rows), 0) AS total_success,
    COALESCE(SUM(failed_rows), 0) AS total_failed,
    COALESCE(SUM(duplicate_rows), 0) AS total_dups,
    MAX(created_at) AS last_date
    FROM import_jobs")->fetch_assoc();

$modCounts = [
    'doctors' => (int)$con->query('SELECT COUNT(*) FROM doctb')->fetch_row()[0],
    'patients' => (int)$con->query('SELECT COUNT(*) FROM patreg')->fetch_row()[0],
    'appointments' => (int)$con->query('SELECT COUNT(*) FROM appointmenttb')->fetch_row()[0],
];

$depts = [];
$dr = $con->query("SELECT DISTINCT spec FROM doctb WHERE spec IS NOT NULL AND spec <> '' ORDER BY spec ASC");
if ($dr) while ($r = $dr->fetch_row()) $depts[] = $r[0];

$pageTitle = 'Import & Export Centre — Global Hospitals';
include __DIR__ . '/include/ui_head.php';

hms_render_shell_start([
    'role' => 'admin',
    'userName' => $_SESSION['username'] ?? 'Administrator',
    'userSub' => 'Hospital Administrator',
    'pageHeading' => 'Import & Export Centre',
    'breadcrumb' => 'Admin Console / Import & Export / ' . ucfirst($tab),
    'activeKey' => 'ie-' . $tab,
    'logoutUrl' => 'logout1.php',
    'navGroups' => [
        'Overview' => [
            ['key' => 'overview', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => 'admin-panel1.php?view=overview'],
        ],
        'Hospital Operations' => [
            ['key' => 'appointments', 'label' => 'Appointments', 'icon' => 'calendar-check', 'href' => 'admin-panel1.php?view=appointments'],
            ['key' => 'patients', 'label' => 'Patients', 'icon' => 'users', 'href' => 'admin-panel1.php?view=patients'],
            ['key' => 'doctors', 'label' => 'Doctors', 'icon' => 'stethoscope', 'href' => 'admin-panel1.php?view=doctors'],
        ],
        'Import & Export' => [
            ['key' => 'ie-dashboard', 'label' => 'Import Dashboard', 'icon' => 'layout-grid', 'href' => 'import-export.php?tab=dashboard'],
            ['key' => 'ie-import', 'label' => 'Bulk Import Wizard', 'icon' => 'upload-cloud', 'href' => 'import-export.php?tab=import'],
            ['key' => 'ie-export', 'label' => 'Export Data', 'icon' => 'download', 'href' => 'import-export.php?tab=export'],
            ['key' => 'ie-history', 'label' => 'Import History', 'icon' => 'history', 'href' => 'import-export.php?tab=history'],
            ['key' => 'ie-templates', 'label' => 'Download Templates', 'icon' => 'file-spreadsheet', 'href' => 'import-export.php?tab=templates'],
        ],
    ],
]);
?>

<style>
  .hms-dropzone {
    border: 2px dashed var(--hms-border);
    border-radius: 18px;
    padding: 2.5rem 1.5rem;
    text-align: center;
    background: var(--hms-surface-alt);
    transition: all 200ms ease;
    cursor: pointer;
  }
  .hms-dropzone.dragover {
    border-color: var(--hms-primary);
    background: var(--hms-primary-soft);
  }
</style>

<!-- Sub-navigation Tabs -->
<div class="d-flex flex-wrap gap-2 mb-4">
  <?php
  $tabs = [
    'dashboard' => ['layout-grid', 'Dashboard'],
    'import' => ['upload-cloud', 'Bulk Import'],
    'export' => ['download', 'Export Data'],
    'history' => ['history', 'Import History'],
    'templates' => ['file-spreadsheet', 'Templates'],
  ];
  foreach ($tabs as $k => [$ic, $lbl]): ?>
    <a href="import-export.php?tab=<?php echo $k; ?>" class="btn-hms btn-hms-sm <?php echo $tab === $k ? 'btn-hms-primary' : 'btn-hms-outline'; ?>">
      <i data-lucide="<?php echo $ic; ?>" class="icon-xs"></i><?php echo $lbl; ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($tab === 'dashboard'): ?>
  <!-- 5 Real Statistics Cards -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-xl">
      <div class="hms-stat-card">
        <span class="hms-icon-box" style="width:40px;height:40px;background:#EFF6FF;color:#2563EB;"><i data-lucide="layers" class="icon-md"></i></span>
        <div class="hms-stat-val"><?php echo (int)$stats['total_jobs']; ?></div>
        <div class="hms-stat-label">Total Imports</div>
      </div>
    </div>
    <div class="col-6 col-xl">
      <div class="hms-stat-card">
        <span class="hms-icon-box" style="width:40px;height:40px;background:#DCFCE7;color:#15803D;"><i data-lucide="check-circle-2" class="icon-md"></i></span>
        <div class="hms-stat-val"><?php echo (int)$stats['total_success']; ?></div>
        <div class="hms-stat-label">Successfully Imported</div>
      </div>
    </div>
    <div class="col-6 col-xl">
      <div class="hms-stat-card">
        <span class="hms-icon-box" style="width:40px;height:40px;background:#FEE2E2;color:#DC2626;"><i data-lucide="alert-circle" class="icon-md"></i></span>
        <div class="hms-stat-val"><?php echo (int)$stats['total_failed']; ?></div>
        <div class="hms-stat-label">Failed Records</div>
      </div>
    </div>
    <div class="col-6 col-xl">
      <div class="hms-stat-card">
        <span class="hms-icon-box" style="width:40px;height:40px;background:#FEF3C7;color:#B45309;"><i data-lucide="copy" class="icon-md"></i></span>
        <div class="hms-stat-val"><?php echo (int)$stats['total_dups']; ?></div>
        <div class="hms-stat-label">Duplicates Skipped</div>
      </div>
    </div>
    <div class="col-12 col-xl">
      <div class="hms-stat-card">
        <span class="hms-icon-box" style="width:40px;height:40px;background:#F3E8FF;color:#7C3AED;"><i data-lucide="clock" class="icon-md"></i></span>
        <div class="hms-stat-val" style="font-size:1.15rem;"><?php echo $stats['last_date'] ? date('d M Y', strtotime($stats['last_date'])) : 'No imports'; ?></div>
        <div class="hms-stat-label">Last Import Date</div>
      </div>
    </div>
  </div>

  <!-- Module Cards -->
  <div class="row g-4">
    <?php foreach ($modules as $key => $m): ?>
    <div class="col-md-4">
      <div class="hms-card hms-card-hover p-4 h-100 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <div class="hms-icon-box" style="background:<?php echo $m['bg']; ?>;color:<?php echo $m['color']; ?>;">
            <i data-lucide="<?php echo $m['icon']; ?>" class="icon-lg"></i>
          </div>
          <span class="hms-badge badge-neutral"><?php echo (int)$modCounts[$key]; ?> records</span>
        </div>
        <h3 class="h5 mb-1"><?php echo e($m['label']); ?></h3>
        <p class="small text-secondary flex-grow-1 mb-3"><?php echo e($m['desc']); ?></p>
        <div class="d-flex flex-wrap gap-2">
          <a href="import-export.php?tab=import&module=<?php echo $key; ?>" class="btn-hms btn-hms-primary btn-hms-sm flex-fill">
            <i data-lucide="upload" class="icon-xs"></i>Upload File
          </a>
          <a href="download-template.php?module=<?php echo $key; ?>&format=xlsx&mode=sample" class="btn-hms btn-hms-outline btn-hms-sm">
            <i data-lucide="download" class="icon-xs"></i>Template
          </a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

<?php elseif ($tab === 'import'): ?>
  <div class="hms-card">
    <div class="hms-card-header">
      <div>
        <h3 class="h6 mb-0">6-Step Bulk Import Wizard</h3>
        <div class="small text-secondary">Upload Excel (.xlsx) or CSV files up to 10,000 rows with live validation &amp; batch progress.</div>
      </div>
    </div>
    <div class="hms-card-body">
      <div class="hms-stepper mb-4">
        <?php foreach ([1 => 'Module', 2 => 'Upload', 3 => 'Map', 4 => 'Validate', 5 => 'Preview', 6 => 'Results'] as $sn => $sl): ?>
          <div class="hms-step-item <?php echo $sn === 1 ? 'active' : ''; ?>" data-wdot="<?php echo $sn; ?>">
            <div class="hms-step-circle"><?php echo $sn; ?></div>
            <div class="hms-step-label"><?php echo $sl; ?></div>
          </div>
        <?php endforeach; ?>
      </div>

      <input type="hidden" id="ieCsrf" value="<?php echo e(csrf_token()); ?>">

      <!-- Step 1: Select Module -->
      <div class="wiz-step" data-wstep="1">
        <div class="row g-3 mb-4">
          <?php foreach ($modules as $key => $m): ?>
          <div class="col-md-4">
            <button type="button" class="hms-card p-3 w-100 text-start mod-pick <?php echo $preModule === $key ? 'border-primary' : ''; ?>" data-mod="<?php echo $key; ?>" style="cursor:pointer;">
              <div class="d-flex align-items-center gap-3">
                <span class="hms-icon-box" style="width:44px;height:44px;background:<?php echo $m['bg']; ?>;color:<?php echo $m['color']; ?>;">
                  <i data-lucide="<?php echo $m['icon']; ?>" class="icon-md"></i>
                </span>
                <div>
                  <div class="fw-bold"><?php echo e($m['label']); ?></div>
                  <div class="small text-secondary"><?php echo (int)$modCounts[$key]; ?> existing records</div>
                </div>
              </div>
            </button>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="d-flex justify-content-end">
          <button type="button" class="btn-hms btn-hms-primary" id="btnToStep2">Continue to Upload <i data-lucide="arrow-right" class="icon-sm"></i></button>
        </div>
      </div>

      <!-- Step 2: Drag & Drop Upload -->
      <div class="wiz-step d-none" data-wstep="2">
        <div class="hms-dropzone" id="dropZone">
          <i data-lucide="upload-cloud" class="icon-xl mb-2" style="color:var(--hms-primary);width:48px;height:48px;"></i>
          <h4 class="h5 mb-1">Upload your Excel or CSV file</h4>
          <p class="text-secondary small mb-3">Drag and drop your file here, or browse from your computer.<br>Supported formats: <strong>.CSV</strong> and <strong>.XLSX</strong> (max 15 MB, up to 10,000 rows)</p>
          <input type="file" id="fileInput" accept=".csv,.xlsx" class="d-none">
          <div class="d-flex flex-wrap justify-content-center gap-2">
            <button type="button" class="btn-hms btn-hms-primary btn-hms-sm" onclick="document.getElementById('fileInput').click();">
              <i data-lucide="folder-open" class="icon-xs"></i>Browse Files
            </button>
            <a href="download-template.php?module=<?php echo e($preModule); ?>&format=xlsx&mode=sample" id="tplLink" class="btn-hms btn-hms-outline btn-hms-sm">
              <i data-lucide="download" class="icon-xs"></i>Download Sample Template
            </a>
          </div>
        </div>
        <div id="fileMeta" class="alert alert-info py-2 px-3 small mt-3 d-none d-flex justify-content-between align-items-center">
          <span id="fileMetaText"></span>
          <button type="button" class="btn btn-sm btn-link text-danger p-0" id="btnClearFile">Remove</button>
        </div>
        <div class="d-flex justify-content-between mt-4">
          <button type="button" class="btn-hms btn-hms-outline" onclick="goStep(1)"><i data-lucide="arrow-left" class="icon-sm"></i>Back</button>
          <button type="button" class="btn-hms btn-hms-primary" id="btnUploadNext" disabled>Upload &amp; Map Columns <i data-lucide="arrow-right" class="icon-sm"></i></button>
        </div>
      </div>

      <!-- Step 3: Column Mapping -->
      <div class="wiz-step d-none" data-wstep="3">
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Duplicate Handling Strategy</label>
            <select id="dupMode" class="form-select">
              <option value="skip">Skip Existing Records (Recommended)</option>
              <option value="update">Update Existing Records</option>
              <option value="new_only">Import New Records Only</option>
              <option value="cancel_on_error">Cancel Import if Errors Exist</option>
            </select>
          </div>
        </div>
        <div class="hms-table-wrap border rounded-3 mb-4" style="border-color:var(--hms-border)!important;">
          <table class="hms-table">
            <thead><tr><th>Database Field</th><th>Required</th><th>Spreadsheet Column</th></tr></thead>
            <tbody id="mappingBody"></tbody>
          </table>
        </div>
        <div class="d-flex justify-content-between">
          <button type="button" class="btn-hms btn-hms-outline" onclick="goStep(2)"><i data-lucide="arrow-left" class="icon-sm"></i>Back</button>
          <button type="button" class="btn-hms btn-hms-primary" id="btnValidate">Validate Data <i data-lucide="shield-check" class="icon-sm"></i></button>
        </div>
      </div>

      <!-- Step 4 & 5: Validation Summary & Preview -->
      <div class="wiz-step d-none" data-wstep="5">
        <div class="row g-3 mb-4" id="valSummary"></div>
        <div class="hms-table-wrap border rounded-3 mb-4" style="border-color:var(--hms-border)!important;max-height:360px;">
          <table class="hms-table">
            <thead><tr><th>Row</th><th>Status</th><th>Data Preview</th><th>Notes / Errors</th></tr></thead>
            <tbody id="previewBody"></tbody>
          </table>
        </div>
        <div class="d-flex justify-content-between flex-wrap gap-2">
          <button type="button" class="btn-hms btn-hms-outline" onclick="goStep(3)"><i data-lucide="arrow-left" class="icon-sm"></i>Adjust Mapping</button>
          <div class="d-flex gap-2">
            <a href="#" id="errReportBtn" class="btn-hms btn-hms-outline d-none"><i data-lucide="file-warning" class="icon-sm"></i>Download Error Report</a>
            <button type="button" class="btn-hms btn-hms-teal" id="btnStartImport"><i data-lucide="play" class="icon-sm"></i>Confirm &amp; Start Import</button>
          </div>
        </div>
      </div>

      <!-- Step 6: Live Progress & Results -->
      <div class="wiz-step d-none" data-wstep="6">
        <div class="text-center py-3">
          <h4 class="h5 mb-2" id="impStatusTitle">Importing Records...</h4>
          <div class="progress mx-auto mb-3" style="max-width:560px;height:18px;border-radius:99px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary fw-bold" id="impProgressBar" style="width:0%;">0%</div>
          </div>
          <div class="d-flex flex-wrap justify-content-center gap-4 small mb-4" id="impLiveStats"></div>
          <div class="d-none flex-wrap justify-content-center gap-2" id="impDoneBtns">
            <a href="admin-panel1.php?view=doctors" id="viewImportedBtn" class="btn-hms btn-hms-primary btn-hms-sm">View Imported Records</a>
            <a href="#" id="finalErrBtn" class="btn-hms btn-hms-outline btn-hms-sm d-none">Download Error Report</a>
            <a href="import-export.php?tab=import" class="btn-hms btn-hms-outline btn-hms-sm">Import Another File</a>
            <a href="import-export.php?tab=history" class="btn-hms btn-hms-outline btn-hms-sm">View Import History</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    var selectedMod = <?php echo json_encode($preModule); ?>;
    var selectedFile = null;
    var currentJobId = 0;
    var uploadHeaders = [];
    var uploadFields = {};
    var csrf = document.getElementById('ieCsrf').value;

    function goStep(n) {
      document.querySelectorAll('.wiz-step').forEach(function(el){
        el.classList.toggle('d-none', Number(el.getAttribute('data-wstep')) !== n);
      });
      document.querySelectorAll('[data-wdot]').forEach(function(d){
        var sn = Number(d.getAttribute('data-wdot'));
        d.classList.toggle('active', sn === n);
        d.classList.toggle('done', sn < n);
      });
      if (window.hmsInitIcons) window.hmsInitIcons();
    }

    document.querySelectorAll('.mod-pick').forEach(function(btn){
      btn.addEventListener('click', function(){
        selectedMod = btn.getAttribute('data-mod');
        document.querySelectorAll('.mod-pick').forEach(function(b){ b.classList.remove('border-primary'); });
        btn.classList.add('border-primary');
        document.getElementById('tplLink').href = 'download-template.php?module=' + selectedMod + '&format=xlsx&mode=sample';
      });
    });

    document.getElementById('btnToStep2').addEventListener('click', function(){ goStep(2); });

    var dz = document.getElementById('dropZone');
    var fi = document.getElementById('fileInput');
    ['dragenter','dragover'].forEach(function(ev){ dz.addEventListener(ev, function(e){ e.preventDefault(); dz.classList.add('dragover'); }); });
    ['dragleave','drop'].forEach(function(ev){ dz.addEventListener(ev, function(e){ e.preventDefault(); dz.classList.remove('dragover'); }); });
    dz.addEventListener('drop', function(e){ if (e.dataTransfer.files.length) setFile(e.dataTransfer.files[0]); });
    fi.addEventListener('change', function(){ if (fi.files.length) setFile(fi.files[0]); });

    function setFile(f) {
      selectedFile = f;
      document.getElementById('fileMeta').classList.remove('d-none');
      document.getElementById('fileMetaText').textContent = f.name + ' (' + (f.size / 1024).toFixed(1) + ' KB)';
      document.getElementById('btnUploadNext').disabled = false;
    }
    document.getElementById('btnClearFile').addEventListener('click', function(){
      selectedFile = null; fi.value = '';
      document.getElementById('fileMeta').classList.add('d-none');
      document.getElementById('btnUploadNext').disabled = true;
    });

    document.getElementById('btnUploadNext').addEventListener('click', async function(){
      if (!selectedFile) return;
      var btn = this; btn.disabled = true; btn.textContent = 'Uploading...';
      var fd = new FormData();
      fd.append('action', 'upload');
      fd.append('csrf_token', csrf);
      fd.append('module', selectedMod);
      fd.append('file', selectedFile);
      var res = await fetch('import-api.php', { method: 'POST', body: fd });
      var data = await res.json();
      btn.disabled = false; btn.innerHTML = 'Upload &amp; Map Columns';
      if (!data.ok) { Swal.fire('Upload Failed', data.error, 'error'); return; }

      currentJobId = data.job_id;
      uploadHeaders = data.headers;
      uploadFields = data.fields;

      var tbody = document.getElementById('mappingBody');
      tbody.innerHTML = '';
      Object.keys(data.fields).forEach(function(key){
        var fm = data.fields[key];
        var opts = '<option value="">— Ignore / Leave Blank —</option>';
        data.headers.forEach(function(h, idx){
          var sel = (String(data.auto_mapping[key]) === String(idx)) ? 'selected' : '';
          opts += '<option value="' + idx + '" ' + sel + '>' + h.replace(/</g,'&lt;') + '</option>';
        });
        tbody.innerHTML += '<tr><td class="fw-semibold">' + fm.label + '</td><td>' + (fm.required ? '<span class="hms-badge badge-danger">Required</span>' : '<span class="hms-badge badge-neutral">Optional</span>') + '</td><td><select class="form-select form-select-sm map-sel" data-field="' + key + '">' + opts + '</select></td></tr>';
      });
      goStep(3);
    });

    document.getElementById('btnValidate').addEventListener('click', async function(){
      var mapping = {};
      document.querySelectorAll('.map-sel').forEach(function(s){ mapping[s.getAttribute('data-field')] = s.value; });
      var fd = new FormData();
      fd.append('action', 'validate');
      fd.append('csrf_token', csrf);
      fd.append('job_id', currentJobId);
      fd.append('duplicate_mode', document.getElementById('dupMode').value);
      fd.append('mapping', JSON.stringify(mapping));
      var res = await fetch('import-api.php', { method: 'POST', body: fd });
      var data = await res.json();
      if (!data.ok) { Swal.fire('Validation Error', data.error, 'error'); return; }

      var s = data.summary;
      document.getElementById('valSummary').innerHTML =
        '<div class="col-6 col-md"><div class="hms-stat-card py-2"><div class="hms-stat-val fs-4">' + s.total + '</div><div class="hms-stat-label">Total</div></div></div>' +
        '<div class="col-6 col-md"><div class="hms-stat-card py-2"><div class="hms-stat-val fs-4 text-success">' + s.valid + '</div><div class="hms-stat-label">Valid</div></div></div>' +
        '<div class="col-6 col-md"><div class="hms-stat-card py-2"><div class="hms-stat-val fs-4 text-primary">' + s.update + '</div><div class="hms-stat-label">To Update</div></div></div>' +
        '<div class="col-6 col-md"><div class="hms-stat-card py-2"><div class="hms-stat-val fs-4 text-warning">' + s.duplicate + '</div><div class="hms-stat-label">Duplicates</div></div></div>' +
        '<div class="col-6 col-md"><div class="hms-stat-card py-2"><div class="hms-stat-val fs-4 text-danger">' + s.invalid + '</div><div class="hms-stat-label">Invalid</div></div></div>';

      var pb = document.getElementById('previewBody'); pb.innerHTML = '';
      data.preview.forEach(function(r){
        var bCls = r.status === 'valid' ? 'badge-success' : (r.status === 'update' ? 'badge-primary' : (r.status === 'duplicate' ? 'badge-warning' : 'badge-danger'));
        var summary = Object.values(r.data).filter(Boolean).slice(0, 4).join(' • ');
        pb.innerHTML += '<tr><td>#' + r.row_num + '</td><td><span class="hms-badge ' + bCls + '">' + r.status + '</span></td><td class="small">' + summary.replace(/</g,'&lt;') + '</td><td class="small text-danger">' + (r.error || '—').replace(/</g,'&lt;') + '</td></tr>';
      });

      var errBtn = document.getElementById('errReportBtn');
      if (s.invalid > 0 || s.duplicate > 0) {
        errBtn.href = 'download-template.php?type=errors&job_id=' + currentJobId;
        errBtn.classList.remove('d-none');
      } else { errBtn.classList.add('d-none'); }

      goStep(5);
    });

    document.getElementById('btnStartImport').addEventListener('click', function(){
      goStep(6);
      runBatch();
    });

    async function runBatch() {
      var fd = new FormData();
      fd.append('action', 'process_batch');
      fd.append('csrf_token', csrf);
      fd.append('job_id', currentJobId);
      fd.append('batch_size', '150');
      var res = await fetch('import-api.php', { method: 'POST', body: fd });
      var data = await res.json();
      if (!data.ok) { Swal.fire('Import Interrupted', data.error, 'error'); return; }

      var j = data.job;
      var bar = document.getElementById('impProgressBar');
      bar.style.width = data.progress + '%';
      bar.textContent = data.progress + '%';
      document.getElementById('impLiveStats').innerHTML =
        '<span>Processed: <strong>' + j.processed_rows + '/' + j.total_rows + '</strong></span>' +
        '<span class="text-success">Inserted: <strong>' + j.inserted_rows + '</strong></span>' +
        '<span class="text-primary">Updated: <strong>' + j.updated_rows + '</strong></span>' +
        '<span class="text-warning">Duplicates: <strong>' + j.duplicate_rows + '</strong></span>' +
        '<span class="text-danger">Failed: <strong>' + j.failed_rows + '</strong></span>';

      if (!data.done) {
        runBatch();
      } else {
        bar.classList.remove('progress-bar-animated');
        bar.classList.add('bg-success');
        document.getElementById('impStatusTitle').textContent = 'Import Completed Successfully!';
        document.getElementById('viewImportedBtn').href = 'admin-panel1.php?view=' + selectedMod;
        if (Number(j.failed_rows) > 0 || Number(j.duplicate_rows) > 0) {
          var fb = document.getElementById('finalErrBtn');
          fb.href = 'download-template.php?type=errors&job_id=' + currentJobId;
          fb.classList.remove('d-none');
        }
        var btns = document.getElementById('impDoneBtns');
        btns.classList.remove('d-none');
        btns.classList.add('d-flex');
      }
    }
  </script>

<?php elseif ($tab === 'export'): ?>
  <div class="hms-card" style="max-width:720px;">
    <div class="hms-card-header"><h3 class="h6 mb-0">Export Hospital Data</h3></div>
    <div class="hms-card-body">
      <form method="get" action="export.php">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Data Module</label>
            <select name="type" class="form-select">
              <option value="doctors">Doctors</option>
              <option value="patients">Patients</option>
              <option value="appointments">Appointments</option>
              <option value="enquiries">Contact Enquiries</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">File Format</label>
            <select name="format" class="form-select">
              <option value="xlsx">Excel Workbook (.xlsx)</option>
              <option value="csv">CSV File (.csv)</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Department (optional)</label>
            <select name="department" class="form-select">
              <option value="">All Departments</option>
              <?php foreach ($depts as $d): ?><option value="<?php echo e($d); ?>"><?php echo e($d); ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Date Range (Appointments)</label>
            <div class="d-flex gap-2">
              <input type="date" name="from_date" class="form-control form-control-sm">
              <input type="date" name="to_date" class="form-control form-control-sm">
            </div>
          </div>
          <div class="col-12">
            <label class="form-check">
              <input class="form-check-input" type="checkbox" name="reimport" value="1">
              <span class="form-check-label small">Export in clean re-importable template header format (Passwords &amp; hashes are never exported)</span>
            </label>
          </div>
          <div class="col-12">
            <button type="submit" class="btn-hms btn-hms-primary"><i data-lucide="download" class="icon-sm"></i>Download Export</button>
          </div>
        </div>
      </form>
    </div>
  </div>

<?php elseif ($tab === 'history'): ?>
  <div class="hms-card">
    <div class="hms-card-header"><h3 class="h6 mb-0">Import History &amp; Audit Logs</h3></div>
    <div class="hms-table-wrap">
      <table class="hms-table">
        <thead><tr><th>Job ID</th><th>Module</th><th>File</th><th>By</th><th>Total</th><th>Inserted</th><th>Updated</th><th>Duplicates</th><th>Failed</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php
          $jr = $con->query('SELECT * FROM import_jobs ORDER BY id DESC LIMIT 50');
          if ($jr->num_rows === 0): ?>
            <tr><td colspan="11" class="text-center text-secondary py-4">No import jobs recorded yet.</td></tr>
          <?php endif;
          while ($j = $jr->fetch_assoc()): ?>
          <tr>
            <td class="fw-semibold">#<?php echo (int)$j['id']; ?></td>
            <td><?php echo e(ucfirst($j['module'])); ?></td>
            <td class="small"><?php echo e($j['file_name']); ?><div class="text-secondary"><?php echo date('d M Y H:i', strtotime($j['created_at'])); ?></div></td>
            <td><?php echo e($j['uploaded_by']); ?></td>
            <td><?php echo (int)$j['total_rows']; ?></td>
            <td class="text-success fw-semibold"><?php echo (int)$j['inserted_rows']; ?></td>
            <td class="text-primary fw-semibold"><?php echo (int)$j['updated_rows']; ?></td>
            <td class="text-warning"><?php echo (int)$j['duplicate_rows']; ?></td>
            <td class="text-danger"><?php echo (int)$j['failed_rows']; ?></td>
            <td><span class="hms-badge badge-neutral"><?php echo e(ucfirst($j['status'])); ?></span></td>
            <td>
              <div class="d-flex gap-1">
                <?php if ((int)$j['failed_rows'] > 0 || (int)$j['duplicate_rows'] > 0): ?>
                  <a href="download-template.php?type=errors&job_id=<?php echo (int)$j['id']; ?>" class="btn-hms btn-hms-outline btn-hms-sm" title="Download Error Report"><i data-lucide="file-warning" class="icon-xs"></i></a>
                <?php endif; ?>
                <?php if ($j['status'] === 'completed' && (int)$j['inserted_rows'] > 0): ?>
                  <button type="button" class="btn btn-sm btn-outline-danger rounded-3" onclick="rollbackJob(<?php echo (int)$j['id']; ?>)" title="Safe Rollback">
                    <i data-lucide="rotate-ccw" class="icon-xs"></i>
                  </button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
  <script>
    function rollbackJob(id) {
      Swal.fire({
        title: 'Rollback Import #' + id + '?',
        text: 'Only unlinked records inserted by this batch will be removed. Linked appointments and audit logs are preserved.',
        icon: 'warning', showCancelButton: true, confirmButtonColor: '#DC2626', confirmButtonText: 'Yes, Rollback'
      }).then(async function(res){
        if (!res.isConfirmed) return;
        var fd = new FormData();
        fd.append('action', 'rollback');
        fd.append('csrf_token', <?php echo json_encode(csrf_token()); ?>);
        fd.append('job_id', id);
        var r = await fetch('import-api.php', { method: 'POST', body: fd });
        var d = await r.json();
        if (d.ok) {
          Swal.fire('Rollback Complete', 'Removed ' + d.removed + ' unlinked records. Preserved ' + d.blocked + ' linked records.', 'success').then(function(){ location.reload(); });
        } else {
          Swal.fire('Rollback Failed', d.error, 'error');
        }
      });
    }
  </script>

<?php elseif ($tab === 'templates'): ?>
  <div class="row g-4">
    <?php foreach ($modules as $key => $m): ?>
    <div class="col-md-4">
      <div class="hms-card p-4 h-100 d-flex flex-column">
        <div class="hms-icon-box mb-3" style="background:<?php echo $m['bg']; ?>;color:<?php echo $m['color']; ?>;">
          <i data-lucide="<?php echo $m['icon']; ?>" class="icon-lg"></i>
        </div>
        <h3 class="h6 mb-1"><?php echo e($m['label']); ?> Template</h3>
        <p class="small text-secondary flex-grow-1 mb-3">Includes formatted headers, sample rows, and an Instructions worksheet (no plaintext passwords).</p>
        <div class="d-grid gap-2">
          <a href="download-template.php?module=<?php echo $key; ?>&format=xlsx&mode=sample" class="btn-hms btn-hms-primary btn-hms-sm"><i data-lucide="file-spreadsheet" class="icon-xs"></i>Excel Template (.xlsx)</a>
          <a href="download-template.php?module=<?php echo $key; ?>&format=csv&mode=sample" class="btn-hms btn-hms-outline btn-hms-sm"><i data-lucide="file-text" class="icon-xs"></i>CSV Template (.csv)</a>
          <a href="download-template.php?module=<?php echo $key; ?>&format=xlsx&mode=blank" class="btn-hms btn-hms-ghost btn-hms-sm">Blank Excel Template</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php
hms_render_shell_end();
include __DIR__ . '/include/ui_scripts.php';
?>
