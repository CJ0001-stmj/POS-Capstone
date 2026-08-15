-- RAM-YUM STORE - migration: supervisor approval on cashier voids
-- Cashiers can only void their own sale, and now must have a manager/admin
-- confirm their password first (see supervisor-verify.php + receipt-history's
-- supervisor modal). This column records who approved it, so the void note
-- can show "Voided by <cashier>, approved by <supervisor>". Run once:
--   mysql -u root -p mms < sales_add_void_approved_by.sql

USE `mms`;

ALTER TABLE `sales`
  ADD COLUMN IF NOT EXISTS `void_approved_by_id` INT(11) NULL DEFAULT NULL
    COMMENT 'Manager/admin who confirmed a cashier-initiated void (see supervisor-verify.php). NULL when the voider was already a manager/admin — no approval needed in that case.'
    AFTER `voided_by`,
  ADD CONSTRAINT `fk_sales_void_approved_by` FOREIGN KEY (`void_approved_by_id`) REFERENCES `users` (`id`);
