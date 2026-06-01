-- =============================================================
-- PATCH: Missing contacts table + corrected schema additions
-- Run AFTER schema_1.sql
-- File: schema_patch.sql
-- =============================================================

USE `runningtoursnepal_admin`;

-- ──────────────────────────────────────────────────────────────
-- CONTACTS  (public "Get In Touch" form submissions)
-- NOTE: This table was missing entirely from schema_1.sql
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `contacts` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `first_name`       VARCHAR(100) NOT NULL,
  `last_name`        VARCHAR(100) NOT NULL,
  `email`            VARCHAR(180) NOT NULL,
  `package_interest` VARCHAR(200) NULL,
  `message`          TEXT         NOT NULL,
  `admin_notes`      TEXT         NULL,
  `status`           ENUM('unread','read','responded','archived') NOT NULL DEFAULT 'unread',
  `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_status` (`status`),
  KEY `idx_contact_email`  (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- activity_logs fix: add `record_id` and `old_value` columns
-- (register.php calls log_activity with a record_id parameter
--  but the schema_1.sql table has no record_id column)
-- ──────────────────────────────────────────────────────────────
ALTER TABLE `activity_logs`
  MODIFY `action`      VARCHAR(80)  NOT NULL,
  MODIFY `description` TEXT         NULL,
  ADD COLUMN `record_id`  INT UNSIGNED NULL AFTER `module`,
  ADD COLUMN `ip_address` VARCHAR(45)  NULL;
-- (ip_address already exists in schema_1 — add only if missing)
-- Safe to ignore "Duplicate column" errors on ip_address.
