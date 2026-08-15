-- RAM-YUM STORE - migration: customer email (optional) + payment method
-- on pending_orders. Contact number is now REQUIRED for orders too (it
-- wasn't before) so customer-order-submit.php can text status updates.
-- Existing rows with no contact on file are left as NULL - back-fill or
-- ignore, they predate this requirement. Payment is cash-only, collected
-- at the counter when staff completes it via orders-process.php. Run once:
--   mysql -u root -p mms < pending_orders_add_email_payment.sql

USE `mms`;

ALTER TABLE `pending_orders`
  ADD COLUMN `customer_email` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Optional - customer_contact (SMS) is still the required channel'
    AFTER `customer_contact`,
  ADD COLUMN `payment_method` ENUM('cash') NOT NULL DEFAULT 'cash'
    COMMENT 'Cash only for now - collected at the counter on completion'
    AFTER `notes`;
