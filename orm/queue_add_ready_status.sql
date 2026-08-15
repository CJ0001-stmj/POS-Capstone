-- RAM-YUM STORE - migration: "ready" status for the queue
-- Splits "preparing" into two customer-facing moments: staff has it in
-- hand (preparing) vs. it's actually sitting ready at the counter
-- (ready). Same who/when pattern as confirmed_at/confirmed_by_email.
-- Run once:
--   mysql -u root -p mms < queue_add_ready_status.sql

USE `mms`;

ALTER TABLE `pending_orders`
  MODIFY COLUMN `status` ENUM('pending','preparing','ready','completed','cancelled') NOT NULL DEFAULT 'pending',
  ADD COLUMN IF NOT EXISTS `ready_at` TIMESTAMP NULL DEFAULT NULL
    COMMENT 'When staff marked this ready for pickup - between confirmed_at (preparing) and processed_at (completed).'
    AFTER `confirmed_by_email`,
  ADD COLUMN IF NOT EXISTS `ready_by_email` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Staff who marked this ready for pickup.'
    AFTER `ready_at`;

ALTER TABLE `reservations`
  MODIFY COLUMN `status` ENUM('reserved','preparing','ready','fulfilled','cancelled') NOT NULL DEFAULT 'reserved',
  ADD COLUMN IF NOT EXISTS `ready_at` TIMESTAMP NULL DEFAULT NULL
    COMMENT 'When staff marked this ready for pickup - between confirmed_at (preparing) and fulfilled_at.'
    AFTER `confirmed_by_email`,
  ADD COLUMN IF NOT EXISTS `ready_by_email` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Staff who marked this ready for pickup.'
    AFTER `ready_at`;
