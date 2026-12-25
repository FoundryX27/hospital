<?php
// Idempotent, non-destructive schema migration for Hospital Management System v2
function hms_column_exists(mysqli $con, string $table, string $column): bool {
    $stmt = $con->prepare(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $cnt = 0;
    $stmt->bind_result($cnt);
    $stmt->fetch();
    $stmt->close();
    return $cnt > 0;
}

function hms_index_exists(mysqli $con, string $table, string $index): bool {
    $stmt = $con->prepare(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?"
    );
    $stmt->bind_param('ss', $table, $index);
    $stmt->execute();
    $cnt = 0;
    $stmt->bind_result($cnt);
    $stmt->fetch();
    $stmt->close();
    return $cnt > 0;
}

function hms_run_migrations(mysqli $con): void {
    // 1. Widen password columns for password_hash()
    $con->query("ALTER TABLE admintb MODIFY password VARCHAR(255) NOT NULL");
    $con->query("ALTER TABLE doctb MODIFY password VARCHAR(255) NOT NULL");
    $con->query("ALTER TABLE patreg MODIFY password VARCHAR(255) NOT NULL");
    $con->query("ALTER TABLE patreg MODIFY cpassword VARCHAR(255) NOT NULL");

    // 2. doctb enhancements
    if (!hms_column_exists($con, 'doctb', 'id')) {
        $con->query("ALTER TABLE doctb ADD COLUMN id INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
    }
    if (!hms_column_exists($con, 'doctb', 'qualifications')) {
        $con->query("ALTER TABLE doctb ADD COLUMN qualifications VARCHAR(120) NULL DEFAULT NULL");
    }
    if (!hms_column_exists($con, 'doctb', 'experience_years')) {
        $con->query("ALTER TABLE doctb ADD COLUMN experience_years INT NULL DEFAULT NULL");
    }
    if (!hms_column_exists($con, 'doctb', 'availability')) {
        $con->query("ALTER TABLE doctb ADD COLUMN availability VARCHAR(100) NOT NULL DEFAULT 'Mon - Sat, 09:00 AM - 05:00 PM'");
    }
    if (!hms_column_exists($con, 'doctb', 'created_at')) {
        $con->query("ALTER TABLE doctb ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
    }

    // 3. patreg enhancements
    if (!hms_column_exists($con, 'patreg', 'created_at')) {
        $con->query("ALTER TABLE patreg ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
    }
    if (!hms_index_exists($con, 'patreg', 'idx_patreg_email')) {
        $con->query("ALTER TABLE patreg ADD INDEX idx_patreg_email (email)");
    }

    // 4. appointmenttb enhancements
    if (!hms_column_exists($con, 'appointmenttb', 'department')) {
        $con->query("ALTER TABLE appointmenttb ADD COLUMN department VARCHAR(60) NULL DEFAULT NULL");
        // Backfill department from doctb.spec
        $con->query("UPDATE appointmenttb a LEFT JOIN doctb d ON LOWER(a.doctor) = LOWER(d.username) SET a.department = COALESCE(d.spec, 'General') WHERE a.department IS NULL");
    }
    if (!hms_column_exists($con, 'appointmenttb', 'approval_status')) {
        $con->query("ALTER TABLE appointmenttb ADD COLUMN approval_status VARCHAR(20) NOT NULL DEFAULT 'Pending'");
        $con->query("UPDATE appointmenttb SET approval_status = CASE 
            WHEN userStatus = 0 OR doctorStatus = 0 THEN 'Cancelled'
            WHEN ID IN (SELECT DISTINCT ID FROM prestb) THEN 'Completed'
            ELSE 'Pending'
        END");
    }
    if (!hms_column_exists($con, 'appointmenttb', 'payment_status')) {
        $con->query("ALTER TABLE appointmenttb ADD COLUMN payment_status VARCHAR(20) NOT NULL DEFAULT 'Pending'");
        $con->query("UPDATE appointmenttb SET payment_status = CASE
            WHEN ID IN (SELECT DISTINCT ID FROM prestb) THEN 'Paid'
            WHEN userStatus = 0 OR doctorStatus = 0 THEN 'Cancelled'
            ELSE 'Pending'
        END");
    }
    if (!hms_column_exists($con, 'appointmenttb', 'payment_method')) {
        $con->query("ALTER TABLE appointmenttb ADD COLUMN payment_method VARCHAR(30) NULL DEFAULT NULL");
    }
    if (!hms_column_exists($con, 'appointmenttb', 'payment_date')) {
        $con->query("ALTER TABLE appointmenttb ADD COLUMN payment_date DATETIME NULL DEFAULT NULL");
    }
    if (!hms_column_exists($con, 'appointmenttb', 'receipt_no')) {
        $con->query("ALTER TABLE appointmenttb ADD COLUMN receipt_no VARCHAR(40) NULL DEFAULT NULL");
        $con->query("UPDATE appointmenttb SET receipt_no = CONCAT('RCPT-', LPAD(ID, 6, '0')) WHERE receipt_no IS NULL");
    }
    if (!hms_column_exists($con, 'appointmenttb', 'created_at')) {
        $con->query("ALTER TABLE appointmenttb ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
    }

    // 5. contact enhancements
    if (!hms_column_exists($con, 'contact', 'id')) {
        $con->query("ALTER TABLE contact ADD COLUMN id INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
    }
    if (!hms_column_exists($con, 'contact', 'created_at')) {
        $con->query("ALTER TABLE contact ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
    }

    // 6. prestb enhancements
    if (!hms_column_exists($con, 'prestb', 'pres_id')) {
        $con->query("ALTER TABLE prestb ADD COLUMN pres_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
    }
    if (!hms_column_exists($con, 'prestb', 'symptoms')) {
        $con->query("ALTER TABLE prestb ADD COLUMN symptoms TEXT NULL DEFAULT NULL");
    }
    if (!hms_column_exists($con, 'prestb', 'diagnosis')) {
        $con->query("ALTER TABLE prestb ADD COLUMN diagnosis TEXT NULL DEFAULT NULL");
    }
    if (!hms_column_exists($con, 'prestb', 'medicines_json')) {
        $con->query("ALTER TABLE prestb ADD COLUMN medicines_json TEXT NULL DEFAULT NULL");
    }
    if (!hms_column_exists($con, 'prestb', 'notes')) {
        $con->query("ALTER TABLE prestb ADD COLUMN notes TEXT NULL DEFAULT NULL");
    }
    if (!hms_column_exists($con, 'prestb', 'follow_up_date')) {
        $con->query("ALTER TABLE prestb ADD COLUMN follow_up_date DATE NULL DEFAULT NULL");
    }
    if (!hms_column_exists($con, 'prestb', 'created_at')) {
        $con->query("ALTER TABLE prestb ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
    }
}
