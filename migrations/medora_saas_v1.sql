-- Medora HMS (FoundryX) Multi-Tenant SaaS Migration v1
-- Completely non-destructive: preserves ALL existing Global Hospitals records as Hospital #1.

CREATE TABLE IF NOT EXISTS `subscription_plans` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(30) NOT NULL UNIQUE,
  `name` VARCHAR(60) NOT NULL,
  `monthly_price` DECIMAL(10,2) NOT NULL,
  `annual_price` DECIMAL(10,2) NOT NULL,
  `doctor_limit` INT NOT NULL DEFAULT 10,
  `staff_limit` INT NOT NULL DEFAULT 25,
  `storage_mb` INT NOT NULL DEFAULT 2048,
  `features_json` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hospitals` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(30) NOT NULL UNIQUE,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `email` VARCHAR(120) NULL,
  `phone` VARCHAR(30) NULL,
  `address` VARCHAR(255) NULL,
  `city` VARCHAR(80) NULL,
  `reg_number` VARCHAR(80) NULL,
  `logo_path` VARCHAR(255) NULL,
  `plan_id` INT NULL,
  `status` VARCHAR(25) NOT NULL DEFAULT 'Active',
  `onboarding_step` INT NOT NULL DEFAULT 1,
  `onboarding_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_hosp_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hospital_subscriptions` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NOT NULL,
  `plan_id` INT NOT NULL,
  `billing_cycle` VARCHAR(15) NOT NULL DEFAULT 'monthly',
  `amount` DECIMAL(10,2) NOT NULL,
  `status` VARCHAR(25) NOT NULL DEFAULT 'pending',
  `razorpay_order_id` VARCHAR(80) NULL,
  `razorpay_payment_id` VARCHAR(80) NULL,
  `starts_at` DATE NULL,
  `ends_at` DATE NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_hs_hosp` (`hospital_id`),
  INDEX `idx_hs_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `platform_owners` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `demo_enquiries` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `hospital_name` VARCHAR(150) NOT NULL,
  `contact_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `plan_interest` VARCHAR(50) NULL,
  `message` TEXT NULL,
  `status` VARCHAR(25) NOT NULL DEFAULT 'New',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `automation_rules` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NOT NULL DEFAULT 1,
  `name` VARCHAR(120) NOT NULL,
  `trigger_event` VARCHAR(60) NOT NULL,
  `channel` VARCHAR(30) NOT NULL DEFAULT 'Email',
  `schedule_expr` VARCHAR(60) NOT NULL DEFAULT 'Immediate',
  `template_body` TEXT NULL,
  `is_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `success_count` INT NOT NULL DEFAULT 0,
  `failure_count` INT NOT NULL DEFAULT 0,
  `last_run_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ar_hosp` (`hospital_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `automation_logs` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NOT NULL DEFAULT 1,
  `rule_id` INT NOT NULL,
  `status` VARCHAR(20) NOT NULL,
  `details` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_al_hosp` (`hospital_id`),
  INDEX `idx_al_rule` (`rule_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tenant_audit_logs` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NULL,
  `actor_role` VARCHAR(30) NOT NULL,
  `actor_name` VARCHAR(80) NOT NULL,
  `action` VARCHAR(80) NOT NULL,
  `details` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_tal_hosp` (`hospital_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
