-- ============================================================
-- Dashboard Analytics & Metrics Schema Enhancement
-- For: Nepal Running Tours Admin Dashboard
-- Engine: MySQL 8.0+ / MariaDB 10.6+
-- Charset: utf8mb4_unicode_ci
-- ============================================================

USE `runningtoursnepal_admin`;

-- ──────────────────────────────────────────────────────────────
-- DASHBOARD METRICS (Cached aggregates for fast queries)
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `dashboard_metrics` (
  `id`                      INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `metric_date`             DATE             NOT NULL COMMENT 'Date when metric was calculated',
  `total_registrations`     INT UNSIGNED     NOT NULL DEFAULT 0,
  `total_customers_unique`  INT UNSIGNED     NOT NULL DEFAULT 0,
  `active_packages`         INT UNSIGNED     NOT NULL DEFAULT 0,
  `pending_registrations`   INT UNSIGNED     NOT NULL DEFAULT 0,
  `confirmed_registrations` INT UNSIGNED     NOT NULL DEFAULT 0,
  `completed_registrations` INT UNSIGNED     NOT NULL DEFAULT 0,
  `cancelled_registrations` INT UNSIGNED     NOT NULL DEFAULT 0,
  `monthly_revenue`         DECIMAL(12,2)    NOT NULL DEFAULT 0.00,
  `ytd_revenue`             DECIMAL(12,2)    NOT NULL DEFAULT 0.00,
  `avg_booking_value`       DECIMAL(10,2)    NOT NULL DEFAULT 0.00,
  `repeat_customers`        INT UNSIGNED     NOT NULL DEFAULT 0,
  `new_customers_month`     INT UNSIGNED     NOT NULL DEFAULT 0,
  `repeat_booking_rate`     DECIMAL(5,2)     NOT NULL DEFAULT 0.00 COMMENT 'Percentage',
  `refunds_count`           INT UNSIGNED     NOT NULL DEFAULT 0,
  `refunds_amount`          DECIMAL(12,2)    NOT NULL DEFAULT 0.00,
  `last_updated_at`         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_metric_date` (`metric_date`),
  KEY `idx_metric_date` (`metric_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- DASHBOARD LOGS (Track admin dashboard access)
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `dashboard_logs` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id`     INT UNSIGNED NOT NULL,
  `action`       VARCHAR(100) NOT NULL COMMENT 'view, export, refresh, etc.',
  `section`      VARCHAR(50)  NULL COMMENT 'bookings, customers, revenue, etc.',
  `ip_address`   VARCHAR(45)  NULL COMMENT 'IPv4 or IPv6',
  `user_agent`   VARCHAR(255) NULL,
  `viewed_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_id` (`admin_id`),
  KEY `idx_viewed_at` (`viewed_at`),
  CONSTRAINT `fk_dlog_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin_users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- MONTHLY REVENUE SNAPSHOT (Pre-computed for each month)
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `monthly_revenue_snapshot` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `year`       SMALLINT UNSIGNED NOT NULL,
  `month`      TINYINT UNSIGNED NOT NULL COMMENT '1-12',
  `revenue`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `bookings`   INT UNSIGNED NOT NULL DEFAULT 0,
  `customers`  INT UNSIGNED NOT NULL DEFAULT 0,
  `avg_value`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_year_month` (`year`, `month`),
  KEY `idx_year_month` (`year`, `month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- TOP PACKAGES CACHE (Most popular tours for dashboard)
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `top_packages_cache` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `package_name`    VARCHAR(200) NOT NULL,
  `package_id`      INT UNSIGNED NULL,
  `total_bookings`  INT UNSIGNED NOT NULL DEFAULT 0,
  `total_revenue`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `avg_group_size`  DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `rating`          DECIMAL(3,2) NULL COMMENT 'Avg customer rating',
  `ranking_position` TINYINT UNSIGNED NOT NULL DEFAULT 99,
  `last_booking_at` DATETIME     NULL,
  `cached_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pkg_name` (`package_name`),
  KEY `idx_ranking` (`ranking_position`),
  CONSTRAINT `fk_tpc_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- CUSTOMER INSIGHTS (Track customer behavior)
-- ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `customer_insights` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`             VARCHAR(180) NOT NULL,
  `first_booking`     DATETIME     NULL,
  `last_booking`      DATETIME     NULL,
  `total_bookings`    INT UNSIGNED NOT NULL DEFAULT 1,
  `lifetime_value`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `is_vip`            TINYINT(1) NOT NULL DEFAULT 0,
  `repeat_rate`       DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `preferred_package` VARCHAR(200) NULL,
  `country`           VARCHAR(80)  NULL,
  `updated_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email` (`email`),
  KEY `idx_is_vip` (`is_vip`),
  KEY `idx_updated_at` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- ENHANCEMENTS TO EXISTING TABLES
-- ──────────────────────────────────────────────────────────────

-- Add missing indexes to registrations table for faster dashboard queries
ALTER TABLE `registrations`
  ADD KEY `idx_reg_created_at` (`created_at`) IF NOT EXISTS,
  ADD KEY `idx_reg_email` (`email`) IF NOT EXISTS,
  ADD KEY `idx_reg_status_created` (`status`, `created_at`) IF NOT EXISTS;

-- Add index to packages table
ALTER TABLE `packages`
  ADD KEY `idx_pkg_created_at` (`created_at`) IF NOT EXISTS;

-- Add index to inquiries table
ALTER TABLE `inquiries`
  ADD KEY `idx_inq_created_at` (`created_at`) IF NOT EXISTS;

-- ──────────────────────────────────────────────────────────────
-- SAMPLE DATA FOR TESTING DASHBOARD
-- ──────────────────────────────────────────────────────────────

-- Insert sample registrations (for testing dashboard)
INSERT IGNORE INTO `registrations` 
(`reference_no`, `first_name`, `last_name`, `email`, `phone`, `package_name`, `preferred_date`, `group_size`, `special_requirements`, `status`, `created_at`) 
VALUES
  ('REG-001', 'John', 'Doe', 'john.doe@example.com', '+1234567890', 'Everest Base Camp', '2026-06-15', '2', 'None', 'confirmed', '2026-01-10 09:00:00'),
  ('REG-002', 'Jane', 'Smith', 'jane.smith@example.com', '+1234567891', 'Annapurna Circuit', '2026-07-01', '3', 'Vegetarian meals', 'confirmed', '2026-02-05 14:30:00'),
  ('REG-003', 'Bob', 'Johnson', 'bob.j@example.com', '+1234567892', 'Manaslu Trek', '2026-08-20', '4', 'None', 'pending', '2026-03-12 11:15:00'),
  ('REG-004', 'Alice', 'Williams', 'alice.w@example.com', '+1234567893', 'Everest Base Camp', '2026-06-22', '2', 'Extra oxygen', 'confirmed', '2026-01-25 16:45:00'),
  ('REG-005', 'Charlie', 'Brown', 'charlie.b@example.com', '+1234567894', 'Langtang Trek', '2026-05-10', '5', 'None', 'completed', '2025-12-01 10:00:00'),
  ('REG-006', 'Diana', 'Martinez', 'diana.m@example.com', '+1234567895', 'Annapurna Circuit', '2026-07-15', '2', 'None', 'confirmed', '2026-02-18 13:20:00'),
  ('REG-007', 'Edward', 'Davis', 'edward.d@example.com', '+1234567896', 'Everest Base Camp', '2026-06-30', '3', 'None', 'cancelled', '2026-02-28 09:30:00'),
  ('REG-008', 'Fiona', 'Wilson', 'fiona.w@example.com', '+1234567897', 'Manaslu Trek', '2026-09-05', '2', 'Vegan requirements', 'pending', '2026-04-10 15:10:00'),
  ('REG-009', 'George', 'Taylor', 'george.t@example.com', '+1234567898', 'Langtang Trek', '2026-06-01', '6', 'None', 'confirmed', '2026-01-20 12:00:00'),
  ('REG-010', 'Helen', 'Anderson', 'helen.a@example.com', '+1234567899', 'Annapurna Circuit', '2026-08-10', '4', 'None', 'pending', '2026-03-25 10:45:00');

-- Insert sample packages (if not exists)
INSERT IGNORE INTO `packages` 
(`title`, `slug`, `destination`, `description`, `price`, `duration`, `distance_km`, `max_altitude`, `difficulty`, `status`, `is_featured`) 
VALUES
  ('Everest Base Camp', 'everest-base-camp', 'Everest Region', 'Trek to the base camp of Mount Everest', '1200.00', '12-14 days', '130', '5364m', 'Hard', 'active', 1),
  ('Annapurna Circuit', 'annapurna-circuit', 'Annapurna Region', 'Classic circuit trek around Annapurna massif', '1000.00', '16-18 days', '160', '5416m', 'Hard', 'active', 1),
  ('Manaslu Trek', 'manaslu-trek', 'Manaslu Region', 'Less crowded high altitude trek', '1100.00', '16-18 days', '177', '5160m', 'Hard', 'active', 0),
  ('Langtang Trek', 'langtang-trek', 'Langtang Region', 'Scenic trek with stunning mountain views', '500.00', '5-7 days', '65', '4610m', 'Moderate', 'active', 1),
  ('Kathmandu Valley Tour', 'kathmandu-valley', 'Kathmandu', 'Cultural tour of temples and UNESCO sites', '300.00', '3 days', '0', '1400m', 'Easy', 'active', 0);

-- Insert sample admin for testing
INSERT IGNORE INTO `admin_users` 
(`name`, `email`, `password_hash`, `role`, `status`) 
VALUES
  ('Dashboard Admin', 'dashboard@runningtoursnepal.com', '$2y$12$giFipD2gf1zsJUKORb2F5.Mco9EQxEsFRYFguklvA9EPALyx9MOYu', 2, 'active');

-- Insert sample dashboard metrics
INSERT IGNORE INTO `dashboard_metrics` 
(`metric_date`, `total_registrations`, `total_customers_unique`, `active_packages`, `pending_registrations`, `confirmed_registrations`, `completed_registrations`, `cancelled_registrations`, `monthly_revenue`, `ytd_revenue`, `avg_booking_value`, `repeat_customers`, `new_customers_month`, `repeat_booking_rate`, `refunds_count`, `refunds_amount`) 
VALUES
  ('2026-06-01', 10, 8, 5, 2, 6, 1, 1, 7200.00, 7200.00, 720.00, 3, 5, 30.00, 1, 1000.00);

-- Insert sample top packages cache
INSERT IGNORE INTO `top_packages_cache` 
(`package_name`, `package_id`, `total_bookings`, `total_revenue`, `avg_group_size`, `rating`, `ranking_position`) 
VALUES
  ('Everest Base Camp', 1, 4, 4800.00, 2.75, '4.5', 1),
  ('Annapurna Circuit', 2, 3, 3000.00, 3.00, '4.7', 2),
  ('Langtang Trek', 4, 2, 1000.00, 5.50, '4.3', 3),
  ('Manaslu Trek', 3, 2, 2200.00, 3.00, '4.8', 4);

-- Insert sample customer insights
INSERT IGNORE INTO `customer_insights` 
(`email`, `first_booking`, `last_booking`, `total_bookings`, `lifetime_value`, `is_vip`, `repeat_rate`, `preferred_package`, `country`) 
VALUES
  ('john.doe@example.com', '2026-01-10', '2026-01-10', 1, 2400.00, 0, 0.00, 'Everest Base Camp', 'USA'),
  ('jane.smith@example.com', '2026-02-05', '2026-02-05', 1, 3000.00, 0, 0.00, 'Annapurna Circuit', 'UK'),
  ('bob.j@example.com', '2026-03-12', '2026-03-12', 1, 4400.00, 0, 0.00, 'Manaslu Trek', 'Canada'),
  ('george.t@example.com', '2026-01-20', '2026-01-20', 1, 3000.00, 0, 0.00, 'Langtang Trek', 'Australia');

-- ──────────────────────────────────────────────────────────────
-- VIEWS FOR DASHBOARD REPORTING
-- ──────────────────────────────────────────────────────────────

-- View: Dashboard Summary Stats
DROP VIEW IF EXISTS `v_dashboard_summary`;
CREATE VIEW `v_dashboard_summary` AS
SELECT
  (SELECT COUNT(*) FROM registrations) AS total_bookings,
  (SELECT COUNT(DISTINCT email) FROM registrations WHERE email <> '') AS total_unique_customers,
  (SELECT COUNT(*) FROM registrations WHERE status = 'pending') AS pending_count,
  (SELECT COUNT(*) FROM registrations WHERE status = 'confirmed') AS confirmed_count,
  (SELECT COUNT(*) FROM packages WHERE status = 'active') AS active_packages,
  (SELECT SUM(COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1)) 
    FROM registrations r LEFT JOIN packages p ON p.title = r.package_name 
    WHERE YEAR(r.created_at) = YEAR(CURDATE())) AS ytd_revenue,
  (SELECT SUM(COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1))
    FROM registrations r LEFT JOIN packages p ON p.title = r.package_name
    WHERE YEAR(r.created_at) = YEAR(CURDATE()) AND MONTH(r.created_at) = MONTH(CURDATE())) AS monthly_revenue;

-- View: Recent Registrations
DROP VIEW IF EXISTS `v_recent_registrations`;
CREATE VIEW `v_recent_registrations` AS
SELECT
  r.reference_no,
  r.first_name,
  r.last_name,
  r.email,
  r.package_name,
  r.preferred_date,
  r.group_size,
  r.status,
  r.created_at,
  COALESCE(p.price, 0) AS price,
  COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1) AS total_amount
FROM registrations r
LEFT JOIN packages p ON p.title = r.package_name
ORDER BY r.created_at DESC;

-- View: Top Packages Performance
DROP VIEW IF EXISTS `v_top_packages`;
CREATE VIEW `v_top_packages` AS
SELECT
  COALESCE(r.package_name, 'Unknown') AS package_name,
  COUNT(*) AS total_bookings,
  SUM(GREATEST(CAST(r.group_size AS UNSIGNED), 1)) AS total_participants,
  COUNT(DISTINCT r.email) AS unique_customers,
  COALESCE(p.price, 0) AS package_price,
  SUM(COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1)) AS total_revenue,
  ROUND(SUM(COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1)) / COUNT(*), 2) AS avg_booking_value
FROM registrations r
LEFT JOIN packages p ON p.title = r.package_name
GROUP BY r.package_name, p.price
ORDER BY total_revenue DESC;

-- View: Customer Repeat Booking Analysis
DROP VIEW IF EXISTS `v_customer_repeat_analysis`;
CREATE VIEW `v_customer_repeat_analysis` AS
SELECT
  r.email,
  COUNT(*) AS booking_count,
  MIN(r.created_at) AS first_booking,
  MAX(r.created_at) AS last_booking,
  COUNT(DISTINCT r.package_name) AS package_variety,
  SUM(COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1)) AS lifetime_value,
  CASE WHEN COUNT(*) > 1 THEN 'Repeat Customer' ELSE 'First Time' END AS customer_type
FROM registrations r
LEFT JOIN packages p ON p.title = r.package_name
WHERE r.email <> ''
GROUP BY r.email
ORDER BY lifetime_value DESC;

-- End of Dashboard Schema Enhancement
