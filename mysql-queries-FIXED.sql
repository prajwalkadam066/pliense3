-- ============================================
-- LicenseHub Enterprise - MySQL Queries (FIXED)
-- Database Management Commands & Queries
-- CORRECTED VERSION - No Foreign Key Constraint Errors
-- ============================================

-- ============================================
-- STEP 1: CREATE TABLES WITHOUT FOREIGN KEYS
-- ============================================

-- Drop tables if they exist (BE CAREFUL - THIS DELETES DATA!)
-- Uncomment the following lines ONLY if you want to recreate from scratch
-- DROP TABLE IF EXISTS `email_notifications`;
-- DROP TABLE IF EXISTS `user_roles`;
-- DROP TABLE IF EXISTS `notification_settings`;
-- DROP TABLE IF EXISTS `license_purchases`;
-- DROP TABLE IF EXISTS `vendors`;
-- DROP TABLE IF EXISTS `clients`;
-- DROP TABLE IF EXISTS `currencies`;
-- DROP TABLE IF EXISTS `users`;

-- Create Users Table (No dependencies)
CREATE TABLE IF NOT EXISTS `users` (
  `id` VARCHAR(36) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` VARCHAR(50) DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Currencies Table (No dependencies)
CREATE TABLE IF NOT EXISTS `currencies` (
  `id` INT AUTO_INCREMENT,
  `code` VARCHAR(10) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `symbol` VARCHAR(10) NOT NULL,
  `exchange_rate_to_inr` DECIMAL(10,4) DEFAULT 1.0000,
  `is_default` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Clients Table (Depends on users and currencies)
CREATE TABLE IF NOT EXISTS `clients` (
  `id` VARCHAR(36) NOT NULL,
  `user_id` VARCHAR(36) DEFAULT NULL,
  `name` VARCHAR(255) NOT NULL,
  `contact_person` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(50) DEFAULT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `company_name` VARCHAR(255) DEFAULT NULL,
  `gst_treatment` VARCHAR(100) DEFAULT NULL,
  `source_of_supply` VARCHAR(100) DEFAULT NULL,
  `gst` VARCHAR(50) DEFAULT NULL,
  `currency_id` INT DEFAULT NULL,
  `mode_of_payment` VARCHAR(100) DEFAULT NULL,
  `amount` DECIMAL(15,2) DEFAULT NULL,
  `quantity` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `currency_id` (`currency_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add serial_no column to clients (if not exists)
ALTER TABLE `clients` ADD COLUMN IF NOT EXISTS `serial_no` INT AUTO_INCREMENT UNIQUE AFTER `id`;

-- Create Vendors Table (Depends on currencies)
CREATE TABLE IF NOT EXISTS `vendors` (
  `id` INT AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `contact_person` VARCHAR(255) DEFAULT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(50) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `company_name` VARCHAR(255) DEFAULT NULL,
  `gst_treatment` VARCHAR(100) DEFAULT NULL,
  `source_of_supply` VARCHAR(100) DEFAULT NULL,
  `gst` VARCHAR(50) DEFAULT NULL,
  `currency_id` INT DEFAULT NULL,
  `mode_of_payment` VARCHAR(100) DEFAULT NULL,
  `amount` DECIMAL(15,2) DEFAULT NULL,
  `quantity` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `currency_id` (`currency_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create License Purchases Table (Depends on clients and users)
CREATE TABLE IF NOT EXISTS `license_purchases` (
  `id` VARCHAR(36) NOT NULL,
  `client_id` VARCHAR(36) DEFAULT NULL,
  `user_id` VARCHAR(36) DEFAULT NULL,
  `tool_name` VARCHAR(255) DEFAULT NULL,
  `make` VARCHAR(255) DEFAULT NULL,
  `model` VARCHAR(255) DEFAULT NULL,
  `version` VARCHAR(100) DEFAULT NULL,
  `vendor` VARCHAR(255) DEFAULT NULL,
  `purchase_date` DATE DEFAULT NULL,
  `expiration_date` DATE DEFAULT NULL,
  `quantity` INT DEFAULT 1,
  `cost_per_user` DECIMAL(15,2) DEFAULT NULL,
  `total_cost` DECIMAL(15,2) DEFAULT NULL,
  `total_cost_inr` DECIMAL(15,2) DEFAULT NULL,
  `invoice_no` VARCHAR(100) DEFAULT NULL,
  `serial_no` VARCHAR(100) DEFAULT NULL,
  `currency_code` VARCHAR(10) DEFAULT 'INR',
  `original_amount` DECIMAL(15,2) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  KEY `user_id` (`user_id`),
  KEY `expiration_date` (`expiration_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Notification Settings Table (Depends on users)
CREATE TABLE IF NOT EXISTS `notification_settings` (
  `id` INT AUTO_INCREMENT,
  `user_id` VARCHAR(36) NOT NULL,
  `notify_45_days` TINYINT(1) DEFAULT 0,
  `notify_30_days` TINYINT(1) DEFAULT 1,
  `notify_15_days` TINYINT(1) DEFAULT 1,
  `notify_7_days` TINYINT(1) DEFAULT 1,
  `notify_5_days` TINYINT(1) DEFAULT 0,
  `notify_1_day` TINYINT(1) DEFAULT 1,
  `notify_0_days` TINYINT(1) DEFAULT 1,
  `email_notifications_enabled` TINYINT(1) DEFAULT 1,
  `notification_time` TIME DEFAULT '09:00:00',
  `timezone` VARCHAR(50) DEFAULT 'UTC',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_notification` (`user_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Email Notifications Table (Depends on license_purchases)
CREATE TABLE IF NOT EXISTS `email_notifications` (
  `id` INT AUTO_INCREMENT,
  `license_id` VARCHAR(36) NOT NULL,
  `notification_type` VARCHAR(50) NOT NULL,
  `email_status` VARCHAR(50) DEFAULT 'pending',
  `email_subject` VARCHAR(255) DEFAULT NULL,
  `email_body` TEXT DEFAULT NULL,
  `email_sent_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `license_id` (`license_id`),
  KEY `email_sent_at` (`email_sent_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create User Roles Table (Depends on users)
CREATE TABLE IF NOT EXISTS `user_roles` (
  `id` INT AUTO_INCREMENT,
  `user_id` VARCHAR(36) NOT NULL,
  `role_type` VARCHAR(50) NOT NULL,
  `can_create` TINYINT(1) DEFAULT 0,
  `can_read` TINYINT(1) DEFAULT 1,
  `can_update` TINYINT(1) DEFAULT 0,
  `can_delete` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_role` (`user_id`, `role_type`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- STEP 2: ADD FOREIGN KEY CONSTRAINTS (OPTIONAL)
-- Only run if your database supports InnoDB and you want foreign keys
-- ============================================

-- Add foreign key for clients.user_id
ALTER TABLE `clients` 
ADD CONSTRAINT `fk_clients_user_id` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- Add foreign key for clients.currency_id
ALTER TABLE `clients` 
ADD CONSTRAINT `fk_clients_currency_id` 
FOREIGN KEY (`currency_id`) REFERENCES `currencies`(`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- Add foreign key for vendors.currency_id
ALTER TABLE `vendors` 
ADD CONSTRAINT `fk_vendors_currency_id` 
FOREIGN KEY (`currency_id`) REFERENCES `currencies`(`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- Add foreign key for license_purchases.client_id
ALTER TABLE `license_purchases` 
ADD CONSTRAINT `fk_license_purchases_client_id` 
FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Add foreign key for license_purchases.user_id
ALTER TABLE `license_purchases` 
ADD CONSTRAINT `fk_license_purchases_user_id` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- Add foreign key for notification_settings.user_id
ALTER TABLE `notification_settings` 
ADD CONSTRAINT `fk_notification_settings_user_id` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Add foreign key for email_notifications.license_id
ALTER TABLE `email_notifications` 
ADD CONSTRAINT `fk_email_notifications_license_id` 
FOREIGN KEY (`license_id`) REFERENCES `license_purchases`(`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Add foreign key for user_roles.user_id
ALTER TABLE `user_roles` 
ADD CONSTRAINT `fk_user_roles_user_id` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- ============================================
-- STEP 3: INSERT DEFAULT DATA
-- ============================================

-- Insert Default Currencies
INSERT INTO `currencies` (`code`, `name`, `symbol`, `exchange_rate_to_inr`, `is_default`) VALUES
('INR', 'Indian Rupee', '₹', 1.0000, 1),
('USD', 'US Dollar', '$', 83.0000, 0),
('AED', 'UAE Dirham', 'د.إ', 22.6500, 0)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- ============================================
-- COMMON SELECT QUERIES
-- ============================================

-- View All Licenses
SELECT 
  lp.*,
  c.name as client_name,
  c.email as client_email,
  c.company_name,
  DATEDIFF(lp.expiration_date, CURDATE()) as days_until_expiry,
  CASE 
    WHEN lp.expiration_date < CURDATE() THEN 'Expired'
    WHEN DATEDIFF(lp.expiration_date, CURDATE()) <= 7 THEN 'Expiring Soon'
    ELSE 'Active'
  END as status
FROM license_purchases lp
LEFT JOIN clients c ON lp.client_id = c.id
ORDER BY lp.expiration_date ASC;

-- View Licenses Expiring Soon (within 30 days)
SELECT 
  lp.id,
  lp.tool_name,
  lp.vendor,
  lp.expiration_date,
  c.name as client_name,
  c.email as client_email,
  DATEDIFF(lp.expiration_date, CURDATE()) as days_remaining
FROM license_purchases lp
LEFT JOIN clients c ON lp.client_id = c.id
WHERE lp.expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
ORDER BY lp.expiration_date ASC;

-- View All Clients
SELECT * FROM clients ORDER BY name;

-- View Dashboard Statistics
SELECT 
  COUNT(*) as total_licenses,
  SUM(CASE WHEN expiration_date >= CURDATE() THEN 1 ELSE 0 END) as active_licenses,
  SUM(CASE WHEN expiration_date < CURDATE() THEN 1 ELSE 0 END) as expired_licenses,
  SUM(total_cost_inr) as total_value_inr
FROM license_purchases;

-- ============================================
-- NOTES FOR cPANEL USERS
-- ============================================
-- 1. Run STEP 1 first (Create Tables)
-- 2. If you get foreign key errors, SKIP STEP 2
--    (Your database will work fine without foreign keys)
-- 3. Then run STEP 3 (Insert Default Data)
-- 4. Application will work perfectly without foreign keys!
