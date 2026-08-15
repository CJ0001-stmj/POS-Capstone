-- RAM-YUM STORE - migration: "preparing" status for the queue
-- Lets staff acknowledge a pending order / reservation ("we got it,
-- preparing it now") without collecting payment yet - separate from
-- Process (completes + collects cash) and Cancel. Adds one new status
-- value to each table plus who/when it was acknowledged, same pattern
-- as processed_by_email/resolved_by_email already used for
-- complete/cancel. Run once:
--   mysql -u root -p mms < queue_add_preparing_status.sql

USE `mms`;

ALTER TABLE `pending_orders`
  MODIFY COLUMN `status` ENUM('pending','preparing','completed','cancelled') NOT NULL DEFAULT 'pending',
  ADD COLUMN IF NOT EXISTS `confirmed_at` TIMESTAMP NULL DEFAULT NULL
    COMMENT 'When staff acknowledged this order as received/preparing - separate from processed_at (complete/cancel).'
    AFTER `processed_at`,
  ADD COLUMN IF NOT EXISTS `confirmed_by_email` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Staff who marked this order as preparing.'
    AFTER `confirmed_at`;

ALTER TABLE `reservations`
  MODIFY COLUMN `status` ENUM('reserved','preparing','fulfilled','cancelled') NOT NULL DEFAULT 'reserved',
  ADD COLUMN IF NOT EXISTS `confirmed_at` TIMESTAMP NULL DEFAULT NULL
    COMMENT 'When staff acknowledged this reservation as received/preparing - separate from fulfilled_at/cancelled_at.'
    AFTER `cancelled_at`,
  ADD COLUMN IF NOT EXISTS `confirmed_by_email` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Staff who marked this reservation as preparing.'
    AFTER `confirmed_at`;
