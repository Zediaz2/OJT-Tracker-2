-- Migration 002: Add title column to journals table

ALTER TABLE `journals`
  ADD COLUMN `title` VARCHAR(200) NOT NULL DEFAULT '' AFTER `week_end`;
