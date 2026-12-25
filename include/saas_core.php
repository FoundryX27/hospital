<?php
// foundryX — Multi-Tenant SaaS Core, v2 Pricing, Maintenance & Isolation Helpers
require_once __DIR__ . '/db_migrate.php';

function hms_ensure_saas(mysqli $con): void {
    static $done = false;
    if ($done) return;
    $done = true;

    foreach (['medora_saas_v1.sql', 'pricing_v2.sql'] as $mf) {
        $sqlFile = dirname(__DIR__) . '/migrations/' . $mf;
        if (is_file($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            foreach (explode(';', $sql) as $stmt) {
                $stmt = trim($stmt);
                if ($stmt !== '') @$con->query($stmt);
            }
        }
    }

    // Add non-destructive hospital_id tenant column to core tables (existing rows = Hospital #1)
    foreach (['admintb', 'doctb', 'patreg', 'appointmenttb', 'prestb', 'contact'] as $tbl) {
        if (!hms_column_exists($con, $tbl, 'hospital_id')) {
            @$con->query("ALTER TABLE `$tbl` ADD COLUMN `hospital_id` INT NOT NULL DEFAULT 1");
            @$con->query("ALTER TABLE `$tbl` ADD INDEX `idx_{$tbl}_hosp` (`hospital_id`)");
        }
    }

    // Add non-destructive bed/branch/badge columns to subscription_plans
    $planCols = [
        'badge' => "VARCHAR(40) NULL DEFAULT NULL",
        'tagline' => "VARCHAR(140) NULL DEFAULT NULL",
        'bed_limit' => "INT NOT NULL DEFAULT 0",
        'branch_limit' => "INT NOT NULL DEFAULT 1",
    ];
    foreach ($planCols as $col => $def) {
        if (!hms_column_exists($con, 'subscription_plans', $col)) {
            @$con->query("ALTER TABLE subscription_plans ADD COLUMN `$col` $def");
        }
    }

    // Add non-destructive maintenance & paise breakdown columns to hospital_subscriptions
    $hsCols = [
        'base_amount_paise' => "BIGINT NULL DEFAULT NULL",
        'maintenance_amount_paise' => "BIGINT NOT NULL DEFAULT 0",
        'addon_amount_paise' => "BIGINT NOT NULL DEFAULT 0",
        'setup_amount_paise' => "BIGINT NOT NULL DEFAULT 0",
        'total_amount_paise' => "BIGINT NULL DEFAULT NULL",
        'maintenance_mode' => "VARCHAR(25) NOT NULL DEFAULT 'none'",
    ];
    foreach ($hsCols as $col => $def) {
        if (!hms_column_exists($con, 'hospital_subscriptions', $col)) {
            @$con->query("ALTER TABLE hospital_subscriptions ADD COLUMN `$col` $def");
        }
    }

    // Sync v2 Pricing Plans for NEW purchases (historical hospital_subscriptions rows are NEVER modified!)
    $v2Plans = [
        ['starter', 'Starter', 2999.00, 29990.00, 5, 10, 0, 1, 5120, '', 'Individual clinics and small medical practices.',
            ['Patient management', 'Doctor management', 'Appointment booking', 'OPD consultation & prescriptions', 'PDF billing & receipts', 'Excel & CSV bulk import/export', 'Patient portal', 'Standard support']],
        ['growth', 'Growth', 5999.00, 59990.00, 15, 30, 20, 1, 25600, 'Recommended', 'Growing clinics, nursing homes and small hospitals.',
            ['All Starter features', 'Department & ward management', 'Appointment & payment reminders', 'Advanced automation centre', 'Advanced analytics & reports', 'Priority support']],
        ['professional', 'Professional', 11999.00, 119990.00, 40, 100, 50, 1, 102400, 'Best for Hospitals', 'Multispeciality hospitals and healthcare organizations.',
            ['All Growth features', 'Custom hospital branding', 'Advanced workflow automation', 'Financial & operational exports', 'Premium support']],
        ['enterprise', 'Enterprise', 24999.00, 249990.00, 100, 250, 100, 3, 256000, 'Enterprise Solution', 'Large hospitals and multi-branch hospital groups.',
            ['All Professional features', 'Multi-branch readiness (3 branches)', 'Centralized administration', 'Dedicated onboarding', 'Dedicated support']],
    ];
    $upPlan = $con->prepare("INSERT INTO subscription_plans (code, name, monthly_price, annual_price, doctor_limit, staff_limit, bed_limit, branch_limit, storage_mb, badge, tagline, features_json, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE name=VALUES(name), monthly_price=VALUES(monthly_price), annual_price=VALUES(annual_price),
        doctor_limit=VALUES(doctor_limit), staff_limit=VALUES(staff_limit), bed_limit=VALUES(bed_limit), branch_limit=VALUES(branch_limit),
        storage_mb=VALUES(storage_mb), badge=VALUES(badge), tagline=VALUES(tagline), features_json=VALUES(features_json)");
    foreach ($v2Plans as $p) {
        $fj = json_encode($p[11]);
        $upPlan->bind_param('ssddiiiiisss', $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7], $p[8], $p[9], $p[10], $fj);
        $upPlan->execute();
    }
    $upPlan->close();

    // Seed Maintenance Plan (Mandatory ₹999/mo = ₹11,988/yr for Annual subscriptions ONLY)
    $mCnt = (int)($con->query('SELECT COUNT(*) FROM maintenance_plans')->fetch_row()[0] ?? 0);
    if ($mCnt === 0) {
        $services = json_encode([
            'Server maintenance & uptime monitoring',
            'Database maintenance & optimization',
            'Automated backup management',
            'Security patches & software updates',
            'Bug fixes & performance tuning',
            'Technical assistance & existing integration maintenance',
        ]);
        $st = $con->prepare("INSERT INTO maintenance_plans (code, name, monthly_fee, monthly_fee_paise, annual_fee, annual_fee_paise, applies_to_annual_only, services_json) VALUES ('annual_standard', 'Annual Platform Maintenance', 999.00, 99900, 11988.00, 1198800, 1, ?)");
        $st->bind_param('s', $services);
        $st->execute();
        $st->close();
    }

    // Seed Optional Add-ons Marketplace
    $aCnt = (int)($con->query('SELECT COUNT(*) FROM subscription_addons')->fetch_row()[0] ?? 0);
    if ($aCnt === 0) {
        $addons = [
            ['extra_doctor', 'Additional Doctor Slot', 299.00, 29900, 'Per doctor / month'],
            ['extra_staff', 'Additional Staff Account', 99.00, 9900, 'Per staff account / month'],
            ['extra_storage_25', 'Additional 25 GB Storage', 499.00, 49900, 'Per 25 GB / month'],
            ['extra_branch', 'Additional Branch', 4999.00, 499900, 'Per branch / month'],
            ['whatsapp_auto', 'WhatsApp Automation', 999.00, 99900, 'Plus usage charges'],
            ['sms_auto', 'SMS Automation', 499.00, 49900, 'Plus usage charges'],
            ['custom_domain', 'Custom Domain Management', 499.00, 49900, 'Per domain / month'],
        ];
        $st = $con->prepare('INSERT INTO subscription_addons (code, name, monthly_price, monthly_price_paise, usage_note) VALUES (?, ?, ?, ?, ?)');
        foreach ($addons as $a) {
            $st->bind_param('ssdis', $a[0], $a[1], $a[2], $a[3], $a[4]);
            $st->execute();
        }
        $st->close();
    }

    // Seed Optional One-Time Implementation Services
    $iCnt = (int)($con->query('SELECT COUNT(*) FROM implementation_services')->fetch_row()[0] ?? 0);
    if ($iCnt === 0) {
        $svcs = [
            ['setup_starter', 'Starter Setup', 'starter', 4999.00, 499900, 'Hospital config, branding & basic onboarding.'],
            ['setup_growth', 'Growth Setup', 'growth', 9999.00, 999900, 'Departments, doctor migration & staff training.'],
            ['setup_professional', 'Professional Setup', 'professional', 19999.00, 1999900, 'Full data migration, workflows & team training.'],
            ['setup_enterprise', 'Enterprise Setup', 'enterprise', 39999.00, 3999900, 'Multi-branch rollout & dedicated onboarding.'],
        ];
        $st = $con->prepare('INSERT INTO implementation_services (code, name, plan_code, one_time_price, one_time_price_paise, description) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($svcs as $s) {
            $st->bind_param('sssdis', $s[0], $s[1], $s[2], $s[3], $s[4], $s[5]);
            $st->execute();
        }
        $st->close();
    }

    // Seed Hospitals #1 & #2 if missing
    $hCnt = (int)($con->query('SELECT COUNT(*) FROM hospitals')->fetch_row()[0] ?? 0);
    if ($hCnt === 0) {
        $proId = (int)($con->query("SELECT id FROM subscription_plans WHERE code='professional' LIMIT 1")->fetch_row()[0] ?? 1);
        $stId = (int)($con->query("SELECT id FROM subscription_plans WHERE code='starter' LIMIT 1")->fetch_row()[0] ?? 1);
        $con->query("INSERT INTO hospitals (id, code, name, slug, email, phone, address, city, plan_id, status, onboarding_step, onboarding_completed) VALUES
            (1, 'HOSP-0001', 'Global Hospitals', 'global-hospitals', 'admin@globalhospitals.local', '9000000001', 'Main Campus', 'Bengaluru', $proId, 'Active', 10, 1),
            (2, 'HOSP-0002', 'CarePlus Medical Centre (Demo)', 'careplus-demo', 'admin@careplus.local', '9000000002', 'Indiranagar', 'Bengaluru', $stId, 'Active', 4, 0)");
    }

    // Seed FoundryX Platform Owner if missing
    $oCnt = (int)($con->query('SELECT COUNT(*) FROM platform_owners')->fetch_row()[0] ?? 0);
    if ($oCnt === 0) {
        $hash = password_hash('foundryx123', PASSWORD_DEFAULT);
        $st = $con->prepare('INSERT INTO platform_owners (username, email, password, full_name) VALUES (?, ?, ?, ?)');
        $u = 'foundryx'; $e = 'owner@foundryx.local'; $n = 'FoundryX Platform Owner';
        $st->bind_param('ssss', $u, $e, $hash, $n);
        $st->execute();
        $st->close();
    }
}

/**
 * Authoritative server-side pricing calculator (all integer paise).
 * Monthly plans: ₹0 maintenance.
 * Annual plans: mandatory ₹999/mo = ₹11,988/yr maintenance.
 */
function hms_calc_checkout(mysqli $con, string $planCode, string $cycle, string $maintMethod = 'annual_upfront', array $addonCodes = [], bool $includeSetup = false): array {
    $st = $con->prepare('SELECT * FROM subscription_plans WHERE code = ? AND is_active = 1 LIMIT 1');
    $st->bind_param('s', $planCode); $st->execute();
    $plan = $st->get_result()->fetch_assoc(); $st->close();
    if (!$plan) throw new RuntimeException('Selected plan not found.');

    $cycle = $cycle === 'annual' ? 'annual' : 'monthly';
    $basePaise = (int)round(($cycle === 'annual' ? (float)$plan['annual_price'] : (float)$plan['monthly_price']) * 100);

    $maintMonthlyPaise = 99900;
    $maintAnnualPaise = 1198800;
    $mp = $con->query("SELECT monthly_fee_paise, annual_fee_paise FROM maintenance_plans WHERE code='annual_standard' AND is_active=1 LIMIT 1")->fetch_assoc();
    if ($mp) {
        $maintMonthlyPaise = (int)$mp['monthly_fee_paise'];
        $maintAnnualPaise = (int)$mp['annual_fee_paise'];
    }

    $maintUpfrontPaise = 0;
    $maintCommitmentPaise = 0;
    $maintMode = 'none';
    if ($cycle === 'annual') {
        $maintMode = $maintMethod === 'monthly_recurring' ? 'monthly_recurring' : 'annual_upfront';
        $maintCommitmentPaise = $maintAnnualPaise;
        $maintUpfrontPaise = $maintMode === 'annual_upfront' ? $maintAnnualPaise : 0;
    }

    // Add-ons
    $addonPaise = 0;
    $selectedAddons = [];
    if ($addonCodes) {
        $mult = $cycle === 'annual' ? 12 : 1;
        $all = $con->query('SELECT code, name, monthly_price_paise FROM subscription_addons WHERE is_active=1')->fetch_all(MYSQLI_ASSOC);
        $byCode = [];
        foreach ($all as $r) $byCode[$r['code']] = $r;
        foreach ($addonCodes as $ac) {
            if (isset($byCode[$ac])) {
                $line = (int)$byCode[$ac]['monthly_price_paise'] * $mult;
                $addonPaise += $line;
                $selectedAddons[] = ['name' => $byCode[$ac]['name'], 'paise' => $line];
            }
        }
    }

    // Optional one-time setup
    $setupPaise = 0;
    $setupName = null;
    if ($includeSetup) {
        $ss = $con->prepare('SELECT name, one_time_price_paise FROM implementation_services WHERE plan_code = ? AND is_active = 1 LIMIT 1');
        $ss->bind_param('s', $planCode); $ss->execute();
        $sr = $ss->get_result()->fetch_assoc(); $ss->close();
        if ($sr) { $setupPaise = (int)$sr['one_time_price_paise']; $setupName = $sr['name']; }
    }

    $payableNowPaise = $basePaise + $maintUpfrontPaise + $addonPaise + $setupPaise;
    $annualCommitmentPaise = $basePaise + $maintCommitmentPaise + $addonPaise + $setupPaise;

    return [
        'plan' => $plan,
        'cycle' => $cycle,
        'base_paise' => $basePaise,
        'maintenance_mode' => $maintMode,
        'maintenance_monthly_paise' => $maintMonthlyPaise,
        'maintenance_annual_paise' => $maintAnnualPaise,
        'maintenance_upfront_paise' => $maintUpfrontPaise,
        'addon_paise' => $addonPaise,
        'addons' => $selectedAddons,
        'setup_paise' => $setupPaise,
        'setup_name' => $setupName,
        'payable_now_paise' => $payableNowPaise,
        'total_commitment_paise' => $annualCommitmentPaise,
    ];
}

function hms_paise_inr(int $paise): string {
    return '₹' . number_format($paise / 100, 0);
}

function current_hospital_id(): int {
    return !empty($_SESSION['hospital_id']) ? (int)$_SESSION['hospital_id'] : 1;
}

function current_hospital(mysqli $con): ?array {
    $hid = current_hospital_id();
    $st = $con->prepare('SELECT h.*, p.name AS plan_name, p.doctor_limit, p.staff_limit FROM hospitals h LEFT JOIN subscription_plans p ON h.plan_id = p.id WHERE h.id = ? LIMIT 1');
    $st->bind_param('i', $hid);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();
    return $row ?: null;
}

function require_owner(): void {
    if (empty($_SESSION['owner_id']) || ($_SESSION['role'] ?? '') !== 'owner') {
        set_flash('warning', 'Owner Access Required', 'Please sign in to the FoundryX Platform Owner portal.');
        header('Location: owner-login.php');
        exit;
    }
}

function hms_log_tenant_audit(mysqli $con, ?int $hospId, string $role, string $actor, string $action, string $details): void {
    $st = $con->prepare('INSERT INTO tenant_audit_logs (hospital_id, actor_role, actor_name, action, details) VALUES (?, ?, ?, ?, ?)');
    $st->bind_param('issss', $hospId, $role, $actor, $action, $details);
    $st->execute();
    $st->close();
}
