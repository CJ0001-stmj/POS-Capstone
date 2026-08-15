-- RAM-YUM STORE - migration: customer email (optional) + payment method
-- on reservations. Contact number was already required for reservations;
-- email is new and optional. Payment is cash-only for now (settled at
-- the counter when staff fulfills it via orders-process.php), so this
-- is a fixed ENUM rather than something the customer picks. Run once:
--   mysql -u root -p mms < reservations_add_email_payment.sql

USE `mms`;

ALTER TABLE `reservations`
  ADD COLUMN `customer_email` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Optional - customer_contact (SMS) is still the required channel'
    AFTER `customer_contact`,
  ADD COLUMN `payment_method` ENUM('cash') NOT NULL DEFAULT 'cash'
    COMMENT 'Cash only for now - collected at the counter on fulfillment'
    AFTER `staff_email`;
