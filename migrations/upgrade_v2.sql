-- Non-destructive Hospital Management System v2 upgrade migration
-- Preserves all existing records in myhmsdb.

-- 1. Widen password columns for bcrypt password_hash() support
ALTER TABLE `admintb` MODIFY `password` VARCHAR(255) NOT NULL;
ALTER TABLE `doctb` MODIFY `password` VARCHAR(255) NOT NULL;
ALTER TABLE `patreg` MODIFY `password` VARCHAR(255) NOT NULL;
ALTER TABLE `patreg` MODIFY `cpassword` VARCHAR(255) NOT NULL;

-- 2. Add optional profile fields to doctb
-- (Run via include/db_migrate.php for idempotent IF NOT EXISTS column checks across MariaDB/MySQL versions)

-- 3. Add approval, payment, and receipt metadata to appointmenttb
-- (Run via include/db_migrate.php)

-- 4. Add primary key and timestamps to contact
-- (Run via include/db_migrate.php)

-- 5. Add structured prescription fields to prestb
-- (Run via include/db_migrate.php)
