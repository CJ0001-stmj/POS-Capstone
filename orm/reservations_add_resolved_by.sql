-- RAM-YUM STORE - migration: track who resolved a reservation
-- reservations already has staff_email (who created it), but nothing
-- records who fulfilled/cancelled it - pending_orders has
-- processed_by_email for that, reservations never got the equivalent.
-- Needed so Audit & Access > Overview can attribute Process/Cancel
-- actions taken on orders.php back to a real user. Run once:
--   mysql -u root -p mms < reservations_add_resolved_by.sql

USE `mms`;

ALTER TABLE `reservations`
  ADD COLUMN `resolved_by_email` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Staff who fulfilled or cancelled this reservation at orders.php - separate from staff_email (who created it).'
    AFTER `staff_email`;
