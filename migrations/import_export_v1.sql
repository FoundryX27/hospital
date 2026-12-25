-- Non-destructive Import & Export Centre Schema Migration v1
-- Preserves all existing tables and records.

CREATE TABLE IF NOT EXISTS `import_jobs` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `module` VARCHAR(30) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_type` VARCHAR(10) NOT NULL,
  `uploaded_by` VARCHAR(80) NOT NULL,
  `duplicate_mode` VARCHAR(30) NOT NULL DEFAULT 'skip',
  `status` VARCHAR(30) NOT NULL DEFAULT 'uploaded',
  `mapping_json` MEDIUMTEXT NULL,
  `total_rows` INT NOT NULL DEFAULT 0,
  `processed_rows` INT NOT NULL DEFAULT 0,
  `valid_rows` INT NOT NULL DEFAULT 0,
  `inserted_rows` INT NOT NULL DEFAULT 0,
  `updated_rows` INT NOT NULL DEFAULT 0,
  `skipped_rows` INT NOT NULL DEFAULT 0,
  `duplicate_rows` INT NOT NULL DEFAULT 0,
  `failed_rows` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME NULL DEFAULT NULL,
  INDEX `idx_ij_module` (`module`),
  INDEX `idx_ij_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `import_job_rows` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NOT NULL,
  `row_num` INT NOT NULL,
  `row_status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `action_taken` VARCHAR(20) NULL DEFAULT NULL,
  `target_record_id` INT NULL DEFAULT NULL,
  `payload_json` TEXT NOT NULL,
  `error_message` TEXT NULL DEFAULT NULL,
  `processed` TINYINT(1) NOT NULL DEFAULT 0,
  INDEX `idx_ijr_job` (`job_id`),
  INDEX `idx_ijr_status` (`job_id`, `row_status`),
  INDEX `idx_ijr_proc` (`job_id`, `processed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `import_errors` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NOT NULL,
  `row_num` INT NOT NULL,
  `field_name` VARCHAR(60) NULL DEFAULT NULL,
  `error_message` VARCHAR(500) NOT NULL,
  `raw_data_json` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ie_job` (`job_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `import_audit_logs` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NULL,
  `actor` VARCHAR(80) NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `module` VARCHAR(30) NOT NULL,
  `details` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ial_job` (`job_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `export_logs` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `module` VARCHAR(30) NOT NULL,
  `format` VARCHAR(10) NOT NULL,
  `exported_by` VARCHAR(80) NOT NULL,
  `record_count` INT NOT NULL DEFAULT 0,
  `filters_json` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
