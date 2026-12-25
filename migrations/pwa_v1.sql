-- foundryX Enterprise PWA & Push Notifications Schema (Non-destructive)
CREATE TABLE IF NOT EXISTS `pwa_devices` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NOT NULL DEFAULT 1,
  `user_id` VARCHAR(80) NOT NULL,
  `role` VARCHAR(20) NOT NULL,
  `app_type` VARCHAR(20) NOT NULL,
  `push_token_hash` VARCHAR(64) NULL,
  `push_token_enc` TEXT NULL,
  `browser_name` VARCHAR(80) NULL,
  `permission_status` VARCHAR(20) NOT NULL DEFAULT 'default',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_active_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_pwadev_user` (`hospital_id`, `role`, `user_id`),
  INDEX `idx_pwadev_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `notification_preferences` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NOT NULL DEFAULT 1,
  `user_id` VARCHAR(80) NOT NULL,
  `role` VARCHAR(20) NOT NULL,
  `push_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `email_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `sms_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_np` (`hospital_id`, `role`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NOT NULL DEFAULT 1,
  `user_id` VARCHAR(80) NOT NULL,
  `role` VARCHAR(20) NOT NULL,
  `title` VARCHAR(140) NOT NULL,
  `body` VARCHAR(400) NOT NULL,
  `target_url` VARCHAR(255) NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_notif_user` (`hospital_id`, `role`, `user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `notification_queue` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NOT NULL DEFAULT 1,
  `role` VARCHAR(20) NOT NULL,
  `user_id` VARCHAR(80) NOT NULL,
  `channel` VARCHAR(20) NOT NULL DEFAULT 'webpush',
  `title` VARCHAR(140) NOT NULL,
  `body` VARCHAR(400) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'queued',
  `attempts` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
