-- RAM-YUM STORE - Order/Reservation cancellation tracking
-- Additive migration on top of whatever created `pending_orders` and
-- `reservations` (orders_db.sql or equivalent). Run once against the
-- same `mms` database:
--   mysql -u root -p mms < migration_order_cancellation.sql
--
-- Lets a customer cancel their own pending order or reservation from
-- customer-order-status.php (with a required reason), and lets staff
-- see WHO cancelled it and WHY from orders.php / order-history.php —
-- previously a cancelled row gave no indication whether the customer
-- backed out or staff cancelled it (e.g. out of stock, no-show).

USE `mms`;

ALTER TABLE `pending_orders`
  ADD COLUMN `cancelled_by` ENUM('staff','customer') NULL DEFAULT NULL AFTER `status`,
  ADD COLUMN `cancellation_reason` VARCHAR(255) NULL DEFAULT NULL AFTER `cancelled_by`,
  ADD COLUMN `cancelled_at` DATETIME NULL DEFAULT NULL AFTER `cancellation_reason`;

ALTER TABLE `reservations`
  ADD COLUMN `cancelled_by` ENUM('staff','customer') NULL DEFAULT NULL AFTER `status`,
  ADD COLUMN `cancellation_reason` VARCHAR(255) NULL DEFAULT NULL AFTER `cancelled_by`;
-- reservations already has a `cancelled_at` column (set by the existing
-- staff cancel path in orders-process.php) — not re-added here.
