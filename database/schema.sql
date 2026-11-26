-- Global College Clearance Management System
-- Complete MySQL 8+ InnoDB Schema

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `system_settings`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `password_reset_requests`;
DROP TABLE IF EXISTS `certificates`;
DROP TABLE IF EXISTS `appeals`;
DROP TABLE IF EXISTS `clearance_resubmissions`;
DROP TABLE IF EXISTS `approval_history`;
DROP TABLE IF EXISTS `clearance_approvals`;
DROP TABLE IF EXISTS `payment_receipts`;
DROP TABLE IF EXISTS `clearance_requests`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `staff_offices`;
DROP TABLE IF EXISTS `clearance_types`;
DROP TABLE IF EXISTS `offices`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Roles
CREATE TABLE `roles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Users
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(80) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NULL UNIQUE,
    `phone` VARCHAR(30) NULL,
    `role` ENUM('admin', 'registrar', 'office_staff', 'student') NOT NULL DEFAULT 'student',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `failed_logins` INT UNSIGNED NOT NULL DEFAULT 0,
    `locked_until` DATETIME NULL,
    `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
    `preferred_language` VARCHAR(10) NOT NULL DEFAULT 'en',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_username` (`username`),
    INDEX `idx_users_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Departments
CREATE TABLE `departments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(20) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `description` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Offices (The 15 Offices in Exact College Order)
CREATE TABLE `offices` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `sequence_number` INT UNSIGNED NOT NULL UNIQUE,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `description` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_offices_sequence` (`sequence_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Staff Office Assignments
CREATE TABLE `staff_offices` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `office_id` INT UNSIGNED NOT NULL,
    `department_id` INT UNSIGNED NULL, -- Non-null only for Department Head office
    `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`office_id`) REFERENCES `offices`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL,
    UNIQUE KEY `uk_staff_office_dept` (`user_id`, `office_id`, `department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Students
CREATE TABLE `students` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `student_id_code` VARCHAR(50) NOT NULL UNIQUE,
    `department_id` INT UNSIGNED NOT NULL,
    `program` ENUM('Regular', 'Extension', 'Weekend') NOT NULL DEFAULT 'Regular',
    `year_of_study` INT UNSIGNED NOT NULL DEFAULT 1,
    `admission_year` INT UNSIGNED NOT NULL DEFAULT 2024,
    `phone` VARCHAR(30) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE RESTRICT,
    INDEX `idx_students_id_code` (`student_id_code`),
    INDEX `idx_students_dept` (`department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Clearance Types (Graduation, Withdrawal, Transfer)
CREATE TABLE `clearance_types` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Clearance Requests
CREATE TABLE `clearance_requests` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `request_number` VARCHAR(50) NOT NULL UNIQUE,
    `student_id` INT UNSIGNED NOT NULL,
    `clearance_type_id` INT UNSIGNED NOT NULL,
    `academic_year` VARCHAR(20) NOT NULL,
    `semester` VARCHAR(20) NOT NULL,
    `reason` TEXT NOT NULL,
    `current_office_sequence` INT UNSIGNED NOT NULL DEFAULT 1,
    `status` ENUM(
        'DRAFT',
        'SUBMITTED',
        'IN_PROGRESS',
        'REJECTED',
        'RESUBMISSION_REQUIRED',
        'APPEAL_PENDING',
        'APPEAL_APPROVED',
        'APPEAL_REJECTED',
        'COMPLETED',
        'CANCELLED'
    ) NOT NULL DEFAULT 'SUBMITTED',
    `declaration_accepted` TINYINT(1) NOT NULL DEFAULT 1,
    `submitted_at` DATETIME NOT NULL,
    `completed_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`clearance_type_id`) REFERENCES `clearance_types`(`id`) ON DELETE RESTRICT,
    INDEX `idx_cr_student` (`student_id`),
    INDEX `idx_cr_status` (`status`),
    INDEX `idx_cr_curr_seq` (`current_office_sequence`),
    INDEX `idx_cr_submitted_at` (`submitted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Payment Receipts
CREATE TABLE `payment_receipts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `clearance_request_id` INT UNSIGNED NOT NULL,
    `original_filename` VARCHAR(255) NOT NULL,
    `stored_filename` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_size` INT UNSIGNED NOT NULL,
    `mime_type` VARCHAR(100) NOT NULL,
    `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`clearance_request_id`) REFERENCES `clearance_requests`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Clearance Approvals (15 office records per clearance request)
CREATE TABLE `clearance_approvals` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `clearance_request_id` INT UNSIGNED NOT NULL,
    `office_id` INT UNSIGNED NOT NULL,
    `sequence_number` INT UNSIGNED NOT NULL,
    `status` ENUM('LOCKED', 'PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'LOCKED',
    `acted_by_user_id` INT UNSIGNED NULL,
    `comments` TEXT NULL,
    `rejection_reason` TEXT NULL,
    `decision_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`clearance_request_id`) REFERENCES `clearance_requests`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`office_id`) REFERENCES `offices`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`acted_by_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    UNIQUE KEY `uk_req_office` (`clearance_request_id`, `office_id`),
    INDEX `idx_approvals_status` (`status`),
    INDEX `idx_approvals_seq` (`sequence_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Approval History (Immutable Audit Log of Decisions)
CREATE TABLE `approval_history` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `clearance_request_id` INT UNSIGNED NOT NULL,
    `office_id` INT UNSIGNED NULL,
    `sequence_number` INT UNSIGNED NULL,
    `action` ENUM('SUBMITTED', 'APPROVED', 'REJECTED', 'RESUBMITTED', 'APPEAL_SUBMITTED', 'APPEAL_APPROVED', 'APPEAL_REJECTED', 'STAGE_REOPENED', 'REVOKED') NOT NULL,
    `acted_by_user_id` INT UNSIGNED NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`clearance_request_id`) REFERENCES `clearance_requests`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`office_id`) REFERENCES `offices`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`acted_by_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_history_request` (`clearance_request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Clearance Resubmissions
CREATE TABLE `clearance_resubmissions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `clearance_request_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `explanation` TEXT NOT NULL,
    `new_receipt_id` INT UNSIGNED NULL,
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`clearance_request_id`) REFERENCES `clearance_requests`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`new_receipt_id`) REFERENCES `payment_receipts`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Appeals
CREATE TABLE `appeals` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `clearance_request_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `rejected_office_id` INT UNSIGNED NOT NULL,
    `student_reason` TEXT NOT NULL,
    `supporting_attachment` VARCHAR(255) NULL,
    `status` ENUM('SUBMITTED', 'UNDER_REVIEW', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'SUBMITTED',
    `registrar_user_id` INT UNSIGNED NULL,
    `registrar_decision_notes` TEXT NULL,
    `decided_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`clearance_request_id`) REFERENCES `clearance_requests`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`rejected_office_id`) REFERENCES `offices`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`registrar_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_appeals_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Certificates
CREATE TABLE `certificates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `certificate_number` VARCHAR(80) NOT NULL UNIQUE,
    `clearance_request_id` INT UNSIGNED NOT NULL UNIQUE,
    `student_id` INT UNSIGNED NOT NULL,
    `verification_token` VARCHAR(64) NOT NULL UNIQUE,
    `is_revoked` TINYINT(1) NOT NULL DEFAULT 0,
    `revocation_reason` TEXT NULL,
    `revoked_by_user_id` INT UNSIGNED NULL,
    `issued_at` DATETIME NOT NULL,
    `revoked_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`clearance_request_id`) REFERENCES `clearance_requests`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`revoked_by_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_cert_token` (`verification_token`),
    INDEX `idx_cert_number` (`certificate_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Password Reset Requests
CREATE TABLE `password_reset_requests` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `reason` TEXT NOT NULL,
    `status` ENUM('PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
    `temp_password` VARCHAR(255) NULL,
    `admin_notes` TEXT NULL,
    `processed_by_user_id` INT UNSIGNED NULL,
    `processed_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`processed_by_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_pwd_reset_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Internal Notifications
CREATE TABLE `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `link` VARCHAR(255) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_notif_user_read` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. System Activity Logs
CREATE TABLE `activity_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(50) NULL,
    `entity_id` INT UNSIGNED NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `details` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_act_user` (`user_id`),
    INDEX `idx_act_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. System Settings
CREATE TABLE `system_settings` (
    `setting_key` VARCHAR(80) PRIMARY KEY,
    `setting_value` TEXT NOT NULL,
    `description` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
