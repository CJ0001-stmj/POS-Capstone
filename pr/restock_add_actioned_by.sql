-- RAM-YUM STORE - migration: track who last actioned a restock request
-- purchase_requests only recorded reviewed_by_id, and only at the
-- 'reviewed' transition — sent_to_supplier/delivered never stamped
-- who did it. Needed so Audit & Access > Overview can attribute
-- restock queue actions back to a real user. Run once:
--   mysql -u root -p mms < restock_add_actioned_by.sql

USE `mms`;

ALTER TABLE `purchase_requests`
  ADD COLUMN IF NOT EXISTS `last_actioned_by_id` INT(11) NULL DEFAULT NULL
    COMMENT 'User who performed the most recent stage transition (review/send/deliver/decline) — see restock-actions.php'
    AFTER `reviewed_by_id`,
  ADD CONSTRAINT `fk_pr_last_actioned_by` FOREIGN KEY (`last_actioned_by_id`) REFERENCES `users` (`id`);
