-- Migration 001: Add journal_photos table for Weekly Journal photo documentation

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
