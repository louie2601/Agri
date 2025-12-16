-- Migration: Add patent status/date/design fields and owners table
-- Run with: mysql -u root -p agri_patent_system < 002_add_patent_fields_and_owners.sql

SET FOREIGN_KEY_CHECKS = 0;

-- Add ip_status (proposed or patented)
ALTER TABLE `patent_applications`
  ADD COLUMN `ip_status` ENUM('proposed','patented') NOT NULL DEFAULT 'proposed' AFTER `subcategory`;

-- Add date_registered
ALTER TABLE `patent_applications`
  ADD COLUMN `date_registered` DATE NULL AFTER `ip_status`;

-- Add design_model (free-text describing design or model)
ALTER TABLE `patent_applications`
  ADD COLUMN `design_model` VARCHAR(150) NULL AFTER `date_registered`;

-- Create patent_owners table to support multiple owners
CREATE TABLE IF NOT EXISTS `patent_owners` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `patent_application_id` INT(11) UNSIGNED NOT NULL,
  `owner_name` VARCHAR(255) NOT NULL,
  `owner_contact` VARCHAR(255) NULL,
  `owner_organization` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `patent_application_id` (`patent_application_id`),
  CONSTRAINT `fk_owner_patent` FOREIGN KEY (`patent_application_id`) REFERENCES `patent_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Optionally initialize date_registered or ip_status as needed via separate scripts
