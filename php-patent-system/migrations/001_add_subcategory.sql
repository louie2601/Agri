-- Migration: Add `subcategory` column to `patent_applications`
-- Run this file with: mysql -u root -p agri_patent_system < 001_add_subcategory.sql

SET FOREIGN_KEY_CHECKS = 0;

-- Add the subcategory column (if it doesn't already exist)
ALTER TABLE `patent_applications`
  ADD COLUMN `subcategory` VARCHAR(100) NULL AFTER `category`;

-- Add an index on subcategory for search performance
ALTER TABLE `patent_applications`
  ADD INDEX `idx_patent_subcategory` (`subcategory`);

SET FOREIGN_KEY_CHECKS = 1;

-- Optional: If you'd like to initialize subcategory values from existing category values,
-- uncomment and run the following line. This will copy `category` into `subcategory` for existing rows.
-- UPDATE patent_applications SET subcategory = category WHERE subcategory IS NULL;
