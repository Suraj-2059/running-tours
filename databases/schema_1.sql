-- ============================================================
-- RunningTours Nepal — Admin Panel Database Schema
-- Engine: MySQL 8.0+ / MariaDB 10.6+
-- Charset: utf8mb4_unicode_ci
-- ============================================================
-- Run once:  mysql -u root -p runningtoursnepal_admin < schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS `runningtoursnepal_admin`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `runningtoursnepal_admin`;

-- ──────────────────────────────────────────────────────────────
-- ADMIN USERS
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id`                INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `name`              VARCHAR(120)     NOT NULL,
  `email`             VARCHAR(180)     NOT NULL,
  `password_hash`     VARCHAR(255)     NOT NULL COMMENT 'bcrypt hash via password_hash()',
  `role`              TINYINT UNSIGNED NOT NULL DEFAULT 3
                      COMMENT '1=Super Admin, 2=Manager, 3=Editor',
  `status`            ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_login_at`     DATETIME         NULL,
  `last_login_ip`     VARCHAR(45)      NULL     COMMENT 'IPv4 or IPv6',
  `password_reset_token`    VARCHAR(64)  NULL,
  `password_reset_expires`  DATETIME     NULL,
  `created_at`        DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_email` (`email`),
  KEY `idx_admin_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default Super Admin  (password: Admin@2026 — CHANGE IMMEDIATELY in production)
INSERT INTO `admin_users` (`name`, `email`, `password_hash`, `role`) VALUES
  ('Super Admin', 'admin@runningtoursnepal.com',
   '$2y$12$giFipD2gf1zsJUKORb2F5.Mco9EQxEsFRYFguklvA9EPALyx9MOYu', -- password: Admin@2026
   1);

-- ──────────────────────────────────────────────────────────────
-- TOUR PACKAGES
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `packages` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `title`       VARCHAR(200)  NOT NULL,
  `slug`        VARCHAR(220)  NOT NULL,
  `destination` VARCHAR(200)  NOT NULL,
  `description` TEXT          NULL,
  `price`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `duration`    VARCHAR(50)   NOT NULL,
  `distance_km` VARCHAR(30)   NULL,
  `max_altitude`VARCHAR(30)   NULL,
  `difficulty`  ENUM('Easy','Moderate','Hard','Extreme','Custom') NOT NULL DEFAULT 'Moderate',
  `status`      ENUM('active','draft','archived') NOT NULL DEFAULT 'draft',
  `image_url`   VARCHAR(500)  NULL,
  `formats`     TEXT          NULL,
  `included_items` TEXT       NULL,
  `excluded_items` TEXT       NULL,
  `max_group_size` SMALLINT UNSIGNED NULL,
  `is_featured` TINYINT(1)    NOT NULL DEFAULT 0,
  `views`       INT UNSIGNED  NOT NULL DEFAULT 0,
  `sort_order`  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_by`  INT UNSIGNED  NULL,
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pkg_slug` (`slug`),
  KEY `idx_pkg_status` (`status`),
  CONSTRAINT `fk_pkg_admin` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- CUSTOMERS
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `customers` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `email`      VARCHAR(180) NOT NULL,
  `phone`      VARCHAR(30)  NULL,
  `country`    VARCHAR(80)  NULL,
  `tag`        ENUM('New','Regular','VIP') NOT NULL DEFAULT 'New',
  `notes`      TEXT         NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cust_email` (`email`),
  KEY `idx_cust_tag` (`tag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- BOOKINGS
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `bookings` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `reference`      VARCHAR(20)   NOT NULL COMMENT 'e.g. RTN-001',
  `customer_id`    INT UNSIGNED  NOT NULL,
  `package_id`     INT UNSIGNED  NOT NULL,
  `departure_date` DATE          NOT NULL,
  `group_size`     TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `amount`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `currency`       CHAR(3)       NOT NULL DEFAULT 'USD',
  `status`         ENUM('Pending','Confirmed','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
  `payment_method` VARCHAR(50)   NULL,
  `payment_status` ENUM('Unpaid','Partial','Paid','Refunded') NOT NULL DEFAULT 'Unpaid',
  `notes`          TEXT          NULL,
  `created_by`     INT UNSIGNED  NULL COMMENT 'NULL = customer self-booked',
  `created_at`     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_booking_ref` (`reference`),
  KEY `idx_booking_status`  (`status`),
  KEY `idx_booking_customer` (`customer_id`),
  KEY `idx_booking_package`  (`package_id`),
  CONSTRAINT `fk_bk_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_bk_package`  FOREIGN KEY (`package_id`)  REFERENCES `packages`  (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_bk_admin`    FOREIGN KEY (`created_by`)  REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- REGISTRATIONS
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `registrations` (
  `id`                    INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `reference_no`          VARCHAR(40)      NOT NULL,
  `first_name`            VARCHAR(100)     NOT NULL,
  `last_name`             VARCHAR(100)     NOT NULL,
  `email`                 VARCHAR(180)     NOT NULL,
  `phone`                 VARCHAR(40)      NULL,
  `package_name`          VARCHAR(200)     NULL,
  `preferred_date`        DATE             NULL,
  `group_size`            VARCHAR(30)      NULL,
  `special_requirements`  TEXT             NULL,
  `admin_notes`           TEXT             NULL,
  `status`                ENUM('pending','contacted','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
  `created_at`            DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reg_reference` (`reference_no`),
  KEY `idx_reg_status` (`status`),
  KEY `idx_reg_package` (`package_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- INQUIRIES
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `inquiries` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(150) NOT NULL,
  `email`       VARCHAR(180) NOT NULL,
  `subject`     VARCHAR(250) NOT NULL,
  `message`     TEXT         NOT NULL,
  `package_ref` VARCHAR(200) NULL,
  `status`      ENUM('unread','read','replied','archived') NOT NULL DEFAULT 'unread',
  `assigned_to` INT UNSIGNED NULL,
  `replied_at`  DATETIME     NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inq_status` (`status`),
  CONSTRAINT `fk_inq_admin` FOREIGN KEY (`assigned_to`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- BLOG POSTS (CMS)
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `blog_posts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`        VARCHAR(300) NOT NULL,
  `slug`         VARCHAR(320) NOT NULL,
  `category`     VARCHAR(80)  NULL,
  `excerpt`      VARCHAR(500) NULL,
  `content`      LONGTEXT     NULL,
  `image_url`    VARCHAR(500) NULL,
  `status`       ENUM('Draft','Published','Archived') NOT NULL DEFAULT 'Draft',
  `views`        INT UNSIGNED NOT NULL DEFAULT 0,
  `author_id`    INT UNSIGNED NULL,
  `published_at` DATETIME     NULL,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_blog_slug` (`slug`),
  KEY `idx_blog_status` (`status`),
  CONSTRAINT `fk_blog_author` FOREIGN KEY (`author_id`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- TESTIMONIALS
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `testimonials` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `country`    VARCHAR(80)  NULL,
  `flag_emoji` VARCHAR(10)  NULL,
  `tour_name`  VARCHAR(200) NULL,
  `rating`     TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `content`    TEXT         NOT NULL,
  `status`     ENUM('Pending','Published','Hidden') NOT NULL DEFAULT 'Pending',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_test_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- COUPONS / DISCOUNTS
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `coupons` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `code`          VARCHAR(50)   NOT NULL,
  `type`          ENUM('Percentage','Fixed') NOT NULL DEFAULT 'Percentage',
  `value`         DECIMAL(10,2) NOT NULL,
  `usage_limit`   INT UNSIGNED  NOT NULL DEFAULT 100,
  `times_used`    INT UNSIGNED  NOT NULL DEFAULT 0,
  `expires_at`    DATE          NULL,
  `status`        ENUM('Active','Paused','Expired') NOT NULL DEFAULT 'Active',
  `created_by`    INT UNSIGNED  NULL,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_coupon_code` (`code`),
  CONSTRAINT `fk_coupon_admin` FOREIGN KEY (`created_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- ACTIVITY LOGS (Audit Trail)
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id`    INT UNSIGNED    NOT NULL,
  `action`      VARCHAR(50)     NOT NULL COMMENT 'Create | Update | Delete | Login | Logout',
  `description` VARCHAR(500)    NOT NULL,
  `module`      VARCHAR(80)     NOT NULL,
  `ip_address`  VARCHAR(45)     NULL,
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_admin`  (`admin_id`),
  KEY `idx_log_action` (`action`),
  KEY `idx_log_module` (`module`),
  KEY `idx_log_time`   (`created_at`),
  CONSTRAINT `fk_log_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin_users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- EMAIL TEMPLATES
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `email_templates` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `subject`    VARCHAR(300) NOT NULL,
  `body`       LONGTEXT     NOT NULL,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `updated_by` INT UNSIGNED NULL,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tmpl_name` (`name`),
  CONSTRAINT `fk_tmpl_admin` FOREIGN KEY (`updated_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default templates
INSERT INTO `email_templates` (`name`, `subject`, `body`) VALUES
('Booking Confirmation',
 '✅ Your RunningTours Nepal Booking is Confirmed — {{booking_ref}}',
 '<p>Dear {{customer_name}},</p><p>Your booking <strong>{{booking_ref}}</strong> for <strong>{{package_name}}</strong> on {{departure_date}} has been confirmed!</p>'),
('7-Day Reminder',
 '⏰ 7 Days to Go — {{package_name}} Departure Checklist',
 '<p>Dear {{customer_name}},</p><p>Just 7 days until your adventure begins! Here is your pre-departure checklist…</p>'),
('Inquiry Auto-Reply',
 '👋 We received your inquiry — RunningTours Nepal',
 '<p>Dear {{customer_name}},</p><p>Thank you for reaching out! Our team will respond within 24 hours.</p>');
