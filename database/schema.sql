-- OJT Tracker Database Schema
-- Engine: MariaDB / MySQL (utf8mb4)
-- Timezone: Asia/Manila (+08:00)

CREATE DATABASE IF NOT EXISTS `ojt_tracker`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ojt_tracker`;

-- Single-user account table (one row)
CREATE TABLE IF NOT EXISTS `user` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `email` VARCHAR(255) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `middle_initial` VARCHAR(10) NOT NULL DEFAULT '',
  `avatar_path` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Single-row application & OJT settings
CREATE TABLE IF NOT EXISTS `settings` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `campus` VARCHAR(150) NOT NULL DEFAULT '',
  `program` VARCHAR(100) NOT NULL DEFAULT '',
  `year_level` VARCHAR(50) NOT NULL DEFAULT '',
  `section` VARCHAR(50) NOT NULL DEFAULT '',
  `company` VARCHAR(200) NOT NULL DEFAULT '',
  `department` VARCHAR(150) NOT NULL DEFAULT '',
  `supervisor_name` VARCHAR(150) NOT NULL DEFAULT '',
  `supervisor_designation` VARCHAR(150) NOT NULL DEFAULT '',
  `required_hours` DECIMAL(6,2) NOT NULL DEFAULT 486.00,
  `start_date` DATE DEFAULT NULL,
  `target_end_date` DATE DEFAULT NULL,
  `work_days` VARCHAR(50) NOT NULL DEFAULT '1,2,3,4,5',
  `logo_path` VARCHAR(255) DEFAULT NULL,
  `journal_title` VARCHAR(200) NOT NULL DEFAULT 'WEEKLY JOURNAL',
  `is_minor` TINYINT(1) NOT NULL DEFAULT 0,
  `has_training_fee` TINYINT(1) NOT NULL DEFAULT 0,
  `term` VARCHAR(100) NOT NULL DEFAULT '',
  `theme` ENUM('dark', 'light') NOT NULL DEFAULT 'dark',
  `accent_color` VARCHAR(20) NOT NULL DEFAULT '#3B82F6',
  `reduce_motion` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Daily Time Record: one row per work_date
CREATE TABLE IF NOT EXISTS `dtr_days` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `work_date` DATE NOT NULL,
  `time_in` DATETIME DEFAULT NULL,
  `time_out` DATETIME DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `is_manual` TINYINT(1) NOT NULL DEFAULT 0,
  `edit_reason` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dtr_work_date` (`work_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Daily Time Record: breaks linked to a DTR day
CREATE TABLE IF NOT EXISTS `dtr_breaks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dtr_day_id` INT UNSIGNED NOT NULL,
  `break_start` DATETIME NOT NULL,
  `break_end` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_dtr_breaks_day` (`dtr_day_id`),
  CONSTRAINT `fk_dtr_breaks_day`
    FOREIGN KEY (`dtr_day_id`) REFERENCES `dtr_days` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Weekly Journals (STI FT-CRD-167-00)
CREATE TABLE IF NOT EXISTS `journals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `week_start` DATE NOT NULL,
  `week_end` DATE NOT NULL,
  `title` VARCHAR(200) NOT NULL DEFAULT '',
  `accomplishments` MEDIUMTEXT DEFAULT NULL,
  `status` ENUM('draft', 'final', 'signed') NOT NULL DEFAULT 'draft',
  `signed_scan_path` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_journals_week_start` (`week_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Weekly Journal Photo Attachments
CREATE TABLE IF NOT EXISTS `journal_photos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` INT UNSIGNED NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(255) NOT NULL DEFAULT '',
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_journal_photos_journal` (`journal_id`),
  CONSTRAINT `fk_journal_photos_journal`
    FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- OJT Document Checklist
CREATE TABLE IF NOT EXISTS `documents` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL DEFAULT '',
  `name` VARCHAR(200) NOT NULL,
  `category` ENUM('pre_ojt', 'during', 'after', 'custom') NOT NULL DEFAULT 'pre_ojt',
  `required` TINYINT(1) NOT NULL DEFAULT 1,
  `applies_when` VARCHAR(100) NOT NULL DEFAULT 'always',
  `status` ENUM('not_started', 'in_progress', 'submitted', 'completed', 'na') NOT NULL DEFAULT 'not_started',
  `due_date` DATE DEFAULT NULL,
  `completed_date` DATE DEFAULT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `sub_checklist` TEXT DEFAULT NULL,
  `is_hidden` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_documents_category_sort` (`category`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quarterly Performance Appraisals (Q1-Q4)
CREATE TABLE IF NOT EXISTS `appraisals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quarter` TINYINT UNSIGNED NOT NULL,
  `rating` DECIMAL(5,2) DEFAULT NULL,
  `evaluation_date` DATE DEFAULT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_appraisals_quarter` (`quarter`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
