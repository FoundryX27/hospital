-- Medora HMS v2.3: Premium Pricing, Add-ons, Setup Services & Mandatory Annual Maintenance
-- Non-destructive: preserves historical hospital_subscriptions & invoices.

CREATE TABLE IF NOT EXISTS `plan_versions` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `plan_id` INT NOT NULL,
  `version_tag` VARCHAR(30) NOT NULL,
  `monthly_price_paise` BIGINT NOT NULL,
  `annual_price_paise` BIGINT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_pv_plan` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `subscription_addons` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(40) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `monthly_price` DECIMAL(10,2) NOT NULL,
  `monthly_price_paise` BIGINT NOT NULL,
  `usage_note` VARCHAR(120) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `implementation_services` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(40) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `plan_code` VARCHAR(30) NOT NULL,
  `one_time_price` DECIMAL(10,2) NOT NULL,
  `one_time_price_paise` BIGINT NOT NULL,
  `description` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `maintenance_plans` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(40) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `monthly_fee` DECIMAL(10,2) NOT NULL DEFAULT 999.00,
  `monthly_fee_paise` BIGINT NOT NULL DEFAULT 99900,
  `annual_fee` DECIMAL(10,2) NOT NULL DEFAULT 11988.00,
  `annual_fee_paise` BIGINT NOT NULL DEFAULT 1198800,
  `applies_to_annual_only` TINYINT(1) NOT NULL DEFAULT 1,
  `services_json` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `maintenance_subscriptions` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NOT NULL,
  `subscription_id` INT NOT NULL,
  `billing_method` VARCHAR(20) NOT NULL DEFAULT 'annual_upfront',
  `monthly_amount_paise` BIGINT NOT NULL DEFAULT 99900,
  `annual_amount_paise` BIGINT NOT NULL DEFAULT 1198800,
  `status` VARCHAR(25) NOT NULL DEFAULT 'pending',
  `waived` TINYINT(1) NOT NULL DEFAULT 0,
  `starts_at` DATE NULL,
  `ends_at` DATE NULL,
  `next_payment_date` DATE NULL,
  `payment_ref` VARCHAR(80) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ms_hosp` (`hospital_id`),
  INDEX `idx_ms_sub` (`subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
