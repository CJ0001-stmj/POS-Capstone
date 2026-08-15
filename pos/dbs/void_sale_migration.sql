-- RAM-YUM STORE - Void Sale migration
-- Run against `mms`:
--   mysql -u root -p mms < void_sale_migration.sql
--
-- Adds tracking columns so a voided receipt records WHO voided it, WHEN,
-- and WHY (customer cancel / item change / etc). status ENUM already
-- has 'voided' from pos_db.sql - this just adds the audit trail on top.

USE `mms`;

ALTER TABLE `sales`
  ADD COLUMN `void_reason` VARCHAR(255) NULL DEFAULT NULL AFTER `status`,
  ADD COLUMN `voided_by` INT(11) NULL DEFAULT NULL AFTER `void_reason`,
  ADD COLUMN `voided_at` DATETIME NULL DEFAULT NULL AFTER `voided_by`,
  ADD CONSTRAINT `fk_sales_voided_by` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
