-- ============================================================================
-- Complaint & Grievance Management System
-- Complete MySQL Database Schema & Sample Data for XAMPP (MySQL / MariaDB)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `complaint_management_system`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `complaint_management_system`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `feedback`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `complaint_status_history`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `complaint_categories`;
DROP TABLE IF EXISTS `staff`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `admin`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users / Citizens Table
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Departments Table
-- ----------------------------------------------------------------------------
CREATE TABLE `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `code` VARCHAR(24) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `head_email` VARCHAR(160) DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_name` (`name`),
  UNIQUE KEY `uq_departments_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Staff Table
-- ----------------------------------------------------------------------------
CREATE TABLE `staff` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` INT UNSIGNED DEFAULT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `designation` VARCHAR(100) NOT NULL DEFAULT 'Grievance Officer',
  `password_hash` VARCHAR(255) NOT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_staff_email` (`email`),
  KEY `idx_staff_department` (`department_id`),
  CONSTRAINT `fk_staff_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Complaint Categories Table
-- ----------------------------------------------------------------------------
CREATE TABLE `complaint_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `default_sla_hours` INT UNSIGNED NOT NULL DEFAULT 72,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Complaints Table
-- ----------------------------------------------------------------------------
CREATE TABLE `complaints` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tracking_id` VARCHAR(32) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED DEFAULT NULL,
  `assigned_staff_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `priority` ENUM('Low', 'Medium', 'High', 'Urgent') NOT NULL DEFAULT 'Medium',
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `attachment_original_name` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Pending', 'In Progress', 'Resolved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `resolution_remarks` TEXT DEFAULT NULL,
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_complaints_tracking_id` (`tracking_id`),
  KEY `idx_complaints_user` (`user_id`),
  KEY `idx_complaints_category` (`category_id`),
  KEY `idx_complaints_department` (`department_id`),
  KEY `idx_complaints_staff` (`assigned_staff_id`),
  KEY `idx_complaints_status` (`status`),
  KEY `idx_complaints_created_at` (`created_at`),
  CONSTRAINT `fk_complaints_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_category`
    FOREIGN KEY (`category_id`) REFERENCES `complaint_categories` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_staff`
    FOREIGN KEY (`assigned_staff_id`) REFERENCES `staff` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Complaint Status History Table
-- ----------------------------------------------------------------------------
CREATE TABLE `complaint_status_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `previous_status` VARCHAR(32) DEFAULT NULL,
  `new_status` VARCHAR(32) NOT NULL,
  `remarks` TEXT DEFAULT NULL,
  `updated_by_role` ENUM('user', 'staff', 'admin') NOT NULL,
  `updated_by_id` INT UNSIGNED NOT NULL,
  `updated_by_name` VARCHAR(120) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_history_complaint` (`complaint_id`),
  CONSTRAINT `fk_history_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Internal Notifications Table
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient_role` ENUM('user', 'staff', 'admin') NOT NULL,
  `recipient_id` INT UNSIGNED NOT NULL,
  `complaint_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_recipient` (`recipient_role`, `recipient_id`, `is_read`),
  KEY `idx_notif_complaint` (`complaint_id`),
  CONSTRAINT `fk_notif_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Feedback & Ratings Table
-- ----------------------------------------------------------------------------
CREATE TABLE `feedback` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_feedback_complaint` (`complaint_id`),
  KEY `idx_feedback_user` (`user_id`),
  CONSTRAINT `fk_feedback_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Admin Table
-- ----------------------------------------------------------------------------
CREATE TABLE `admin` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `role_title` VARCHAR(100) NOT NULL DEFAULT 'System Administrator',
  `password_hash` VARCHAR(255) NOT NULL,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. System Activity Logs Table
-- ----------------------------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_role` ENUM('user', 'staff', 'admin', 'system') NOT NULL,
  `actor_id` INT UNSIGNED DEFAULT NULL,
  `actor_name` VARCHAR(120) NOT NULL,
  `action` VARCHAR(120) NOT NULL,
  `entity_type` VARCHAR(64) DEFAULT NULL,
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_actor` (`actor_role`, `actor_id`),
  KEY `idx_logs_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SAMPLE DATA (All demo accounts use password: "password")
-- Bcrypt hash below is PHP password_hash('password', PASSWORD_BCRYPT)
-- ============================================================================

INSERT INTO `admin` (`id`, `full_name`, `email`, `role_title`, `password_hash`) VALUES
(1, 'Dr. Rajesh Kulkarni', 'admin@portal.edu', 'Chief Grievance Officer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO `departments` (`id`, `name`, `code`, `description`, `head_email`, `status`) VALUES
(1, 'Technical Support', 'TECH', 'Campus Wi-Fi, LMS portal, lab workstations, and email systems.', 'tech.head@portal.edu', 'active'),
(2, 'Administration', 'ADMIN', 'ID cards, official certificates, enrollment records, and general office.', 'admin.head@portal.edu', 'active'),
(3, 'Finance', 'FIN', 'Tuition fee receipts, scholarship disbursement, and refund processing.', 'finance.head@portal.edu', 'active'),
(4, 'Academic Department', 'ACAD', 'Timetable conflicts, examination evaluation, and course registration.', 'acad.head@portal.edu', 'active'),
(5, 'Infrastructure', 'INFRA', 'Classroom facilities, electrical maintenance, HVAC, and sanitation.', 'infra.head@portal.edu', 'active'),
(6, 'Hostel Management', 'HOSTEL', 'Dormitory rooms, mess quality, water supply, and residential security.', 'hostel.head@portal.edu', 'active'),
(7, 'Transport Department', 'TRANS', 'Shuttle bus schedules, route passes, and campus transit safety.', 'transport.head@portal.edu', 'active');

INSERT INTO `staff` (`id`, `department_id`, `full_name`, `email`, `phone`, `designation`, `password_hash`, `status`) VALUES
(1, 1, 'Ananya Deshmukh', 'ananya.staff@portal.edu', '9876501101', 'Senior Systems Engineer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
(2, 5, 'Vikram Nair', 'vikram.staff@portal.edu', '9876501102', 'Facilities Supervisor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
(3, 3, 'Priya Menon', 'priya.staff@portal.edu', '9876501103', 'Accounts Officer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
(4, 6, 'Suresh Verma', 'suresh.staff@portal.edu', '9876501104', 'Assistant Warden', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
(5, 4, 'Meera Iyer', 'meera.staff@portal.edu', '9876501105', 'Academic Coordinator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active');

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `address`, `password_hash`, `status`) VALUES
(1, 'Aarav Sharma', 'aarav.student@portal.edu', '9822011223', 'Block B, Hostel Wing 3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
(2, 'Sneha Patil', 'sneha.student@portal.edu', '9822011224', '14 Residency Road, Pune', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
(3, 'Rohan Kulkarni', 'rohan.citizen@portal.edu', '9822011225', '22 Model Colony, Nashik', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active');

INSERT INTO `complaint_categories` (`id`, `name`, `description`, `default_sla_hours`, `status`) VALUES
(1, 'IT & Network Connectivity', 'Wi-Fi downtime, portal login errors, and hardware faults', 24, 'active'),
(2, 'Fee & Scholarship Billing', 'Duplicate payment, refund delay, or scholarship credit issues', 72, 'active'),
(3, 'Hostel & Mess Facilities', 'Room maintenance, hygiene, water, and dining grievances', 48, 'active'),
(4, 'Academic & Examination', 'Grade discrepancies, attendance corrections, and syllabus issues', 96, 'active'),
(5, 'Campus Infrastructure', 'Classroom projectors, electrical fixtures, and seating repairs', 48, 'active'),
(6, 'Transport & Shuttle', 'Bus delays, route coverage, and pass issuance', 48, 'active');

INSERT INTO `complaints`
(`id`, `tracking_id`, `user_id`, `category_id`, `department_id`, `assigned_staff_id`, `title`, `description`, `priority`, `status`, `resolution_remarks`, `resolved_at`, `created_at`) VALUES
(1, 'CMP-2026-0001', 1, 1, 1, 1, 'Campus Wi-Fi intermittent in Engineering Block C', 'Students on the 2nd and 3rd floors experience packet loss and disconnections every 10 minutes during lab sessions.', 'High', 'Resolved', 'Replaced faulty PoE switch on Floor 2 and rebalanced access point channels. Verified 99.8% uptime over 24h.', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
(2, 'CMP-2026-0002', 2, 2, 3, 3, 'Duplicate tuition fee deduction for Semester VI', 'Online portal timed out during UPI payment, resulting in two debits of INR 42,500. Transaction references attached.', 'Urgent', 'In Progress', 'Bank reconciliation batch #412 verified. Refund voucher forwarded to treasury desk for NEFT reversal.', NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(3, 'CMP-2026-0003', 1, 3, 6, 4, 'Solar water heater malfunction in Hostel Wing B', 'Hot water supply has been unavailable on the north wing since Monday morning.', 'Medium', 'In Progress', 'Inspection completed. Heating element replacement scheduled with vendor tomorrow at 10:00 AM.', NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(4, 'CMP-2026-0004', 3, 5, 5, 2, 'Lecture Hall 204 projector lamp flickering', 'HDMI display cuts out intermittently during morning lectures making slides unreadable.', 'Medium', 'Pending', NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 'CMP-2026-0005', 2, 4, 4, 5, 'Internal assessment marks mismatch in DBMS course', 'LMS shows 18/25 while evaluated answer sheet carries 23/25 signed by course instructor.', 'High', 'Resolved', 'Verified physical answer script with faculty advisor and updated official ERP gradebook.', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY)),
(6, 'CMP-2026-0006', 3, 6, 7, NULL, 'Route 4 evening shuttle departs 10 minutes early', 'Evening 5:30 PM bus left the main gate at 5:20 PM twice this week, leaving commuters stranded.', 'Low', 'Rejected', 'GPS telemetry logs confirm departure at 5:31 PM and 5:32 PM; complainant was waiting at secondary stop.', DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY)),
(7, 'CMP-2026-0007', 1, 5, 5, 2, 'Drinking water cooler leakage near Central Library', 'Flooring near the east reading room entrance is slippery due to continuous drain pipe drip.', 'High', 'Resolved', 'Replaced cracked outlet valve and sanitized surrounding corridor.', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY)),
(8, 'CMP-2026-0008', 2, 1, 1, NULL, 'Student email MFA reset request pending 48 hours', 'Unable to access institutional Microsoft 365 account after changing mobile handset.', 'Medium', 'Pending', NULL, NULL, DATE_SUB(NOW(), INTERVAL 12 HOUR));

INSERT INTO `complaint_status_history` (`complaint_id`, `previous_status`, `new_status`, `remarks`, `updated_by_role`, `updated_by_id`, `updated_by_name`, `created_at`) VALUES
(1, NULL, 'Pending', 'Complaint submitted by citizen.', 'user', 1, 'Aarav Sharma', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1, 'Pending', 'In Progress', 'Assigned to Technical Support (Ananya Deshmukh).', 'admin', 1, 'Dr. Rajesh Kulkarni', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 'In Progress', 'Resolved', 'Replaced faulty PoE switch on Floor 2 and rebalanced access point channels.', 'staff', 1, 'Ananya Deshmukh', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, NULL, 'Pending', 'Complaint submitted by citizen.', 'user', 2, 'Sneha Patil', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2, 'Pending', 'In Progress', 'Assigned to Finance Department (Priya Menon) for urgent reconciliation.', 'admin', 1, 'Dr. Rajesh Kulkarni', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, NULL, 'Pending', 'Complaint submitted by citizen.', 'user', 1, 'Aarav Sharma', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, 'Pending', 'In Progress', 'Assigned to Hostel Management; vendor inspection completed.', 'staff', 4, 'Suresh Verma', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(5, NULL, 'Pending', 'Complaint submitted by citizen.', 'user', 2, 'Sneha Patil', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(5, 'Pending', 'Resolved', 'Verified physical answer script and updated ERP gradebook.', 'staff', 5, 'Meera Iyer', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(6, NULL, 'Pending', 'Complaint submitted by citizen.', 'user', 3, 'Rohan Kulkarni', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(6, 'Pending', 'Rejected', 'GPS telemetry logs confirm bus departed on schedule.', 'admin', 1, 'Dr. Rajesh Kulkarni', DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO `notifications` (`recipient_role`, `recipient_id`, `complaint_id`, `title`, `message`, `is_read`, `created_at`) VALUES
('user', 1, 1, 'Complaint Resolved: CMP-2026-0001', 'Your complaint regarding Campus Wi-Fi has been resolved. Please share your feedback.', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
('user', 1, 3, 'Status Updated: CMP-2026-0003', 'Suresh Verma updated status to In Progress with vendor schedule.', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
('user', 2, 2, 'Assigned to Finance: CMP-2026-0002', 'Priya Menon is investigating your duplicate fee deduction.', 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
('user', 2, 5, 'Complaint Resolved: CMP-2026-0005', 'Your DBMS internal marks mismatch has been corrected.', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
('staff', 1, 1, 'Assigned Complaint: CMP-2026-0001', 'Admin assigned Campus Wi-Fi intermittent in Engineering Block C to you.', 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
('staff', 2, 4, 'New Assignment: CMP-2026-0004', 'Lecture Hall 204 projector lamp flickering assigned to you.', 0, DATE_SUB(NOW(), INTERVAL 20 HOUR)),
('admin', 1, 8, 'New Complaint Filed: CMP-2026-0008', 'Sneha Patil submitted a new complaint in IT & Network Connectivity.', 0, DATE_SUB(NOW(), INTERVAL 12 HOUR));

INSERT INTO `feedback` (`complaint_id`, `user_id`, `rating`, `message`, `created_at`) VALUES
(1, 1, 5, 'Prompt diagnosis and permanent fix. Wi-Fi speeds in Block C are stable now.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(7, 1, 4, 'Issue was fixed cleanly, though signage could have been placed earlier.', DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO `activity_logs` (`actor_role`, `actor_id`, `actor_name`, `action`, `entity_type`, `entity_id`, `details`, `ip_address`, `created_at`) VALUES
('admin', 1, 'Dr. Rajesh Kulkarni', 'ASSIGN_COMPLAINT', 'complaints', 2, 'Assigned CMP-2026-0002 to Finance / Priya Menon', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 3 DAY)),
('staff', 1, 'Ananya Deshmukh', 'RESOLVE_COMPLAINT', 'complaints', 1, 'Marked CMP-2026-0001 as Resolved', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 2 DAY)),
('staff', 5, 'Meera Iyer', 'RESOLVE_COMPLAINT', 'complaints', 5, 'Marked CMP-2026-0005 as Resolved', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 1 DAY)),
('user', 2, 'Sneha Patil', 'SUBMIT_COMPLAINT', 'complaints', 8, 'Submitted CMP-2026-0008', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 12 HOUR));
