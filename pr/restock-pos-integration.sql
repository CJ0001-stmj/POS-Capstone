-- Restock <-> POS integration schema.
-- Run against same `mms` database as pos_db.sql:
--   mysql -u root -p mms < restock-pos-integration.sql
-- Safe to re-run — uses IF NOT EXISTS / catches "already exists" pieces.

USE `mms`;

-- --------------------------------------------------------
-- 1. products needs a `unit` column — restock.php reads p.unit
--    (e.g. "5 pcs left") and pos_db.sql never defined it.
-- --------------------------------------------------------
ALTER TABLE `products`
    ADD COLUMN IF NOT EXISTS `unit` VARCHAR(20) NOT NULL DEFAULT 'pcs' AFTER `low_stock_threshold`;

-- --------------------------------------------------------
-- 2. purchase_requests — the core restock request table.
--    Create fresh if it doesn't exist yet (covers a clean install).
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `purchase_requests` (
    `id`                  INT(11) NOT NULL AUTO_INCREMENT,
    `requested_by_id`     INT(11) NOT NULL,
    `batch_id`            CHAR(32) NULL DEFAULT NULL,
    `product_id`          INT(11) NULL DEFAULT NULL,
    `quantity_requested`  INT(11) NOT NULL DEFAULT 0,
    `stage`               ENUM('requested','reviewed','sent_to_supplier','delivered','declined')
                          NOT NULL DEFAULT 'requested',
    `status`              VARCHAR(20) NOT NULL DEFAULT 'pending',
    `reviewed_by_id`      INT(11) NULL DEFAULT NULL,
    `reviewed_at`         DATETIME NULL DEFAULT NULL,
    `stock_at_review`     INT(11) NULL DEFAULT NULL,
    `sent_at`             DATETIME NULL DEFAULT NULL,
    `delivered_at`        DATETIME NULL DEFAULT NULL,
    `quantity_received`   INT(11) NULL DEFAULT NULL,
    `supplier_note`       VARCHAR(255) NULL DEFAULT NULL,
    `decline_reason`      VARCHAR(255) NULL DEFAULT NULL,
    `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pr_batch` (`batch_id`),
    KEY `idx_pr_stage` (`stage`, `created_at`),
    CONSTRAINT `fk_pr_requester` FOREIGN KEY (`requested_by_id`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_pr_product`   FOREIGN KEY (`product_id`)      REFERENCES `products` (`id`),
    CONSTRAINT `fk_pr_reviewer`  FOREIGN KEY (`reviewed_by_id`)  REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- If purchase_requests already existed from before (older schema without
-- these columns), this add them without wiping data. Ignore "duplicate
-- column" errors if some already there.
ALTER TABLE `purchase_requests`
    ADD COLUMN IF NOT EXISTS `batch_id`           CHAR(32) NULL DEFAULT NULL AFTER `requested_by_id`,
    ADD COLUMN IF NOT EXISTS `product_id`         INT(11) NULL DEFAULT NULL AFTER `batch_id`,
    ADD COLUMN IF NOT EXISTS `quantity_requested` INT(11) NOT NULL DEFAULT 0 AFTER `product_id`,
    ADD COLUMN IF NOT EXISTS `stage`              ENUM('requested','reviewed','sent_to_supplier','delivered','declined') NOT NULL DEFAULT 'requested',
    ADD COLUMN IF NOT EXISTS `reviewed_by_id`     INT(11) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `reviewed_at`        DATETIME NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `stock_at_review`    INT(11) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `sent_at`            DATETIME NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `delivered_at`       DATETIME NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `quantity_received`  INT(11) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `supplier_note`      VARCHAR(255) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `decline_reason`     VARCHAR(255) NULL DEFAULT NULL;

CREATE INDEX IF NOT EXISTS idx_pr_batch ON `purchase_requests` (`batch_id`);
CREATE INDEX IF NOT EXISTS idx_pr_stage ON `purchase_requests` (`stage`, `created_at`);
CREATE INDEX IF NOT EXISTS idx_products_low_stock ON `products` (`stock_qty`, `low_stock_threshold`);

-- --------------------------------------------------------
-- 3. restock_notifications — bell dropdown feed on every stage change.
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `restock_notifications` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`     INT NOT NULL COMMENT 'recipient (requester, or a reviewer for new bulk submissions)',
    `request_id`  INT NOT NULL,
    `stage`       VARCHAR(30) NOT NULL,
    `message`     VARCHAR(255) NOT NULL,
    `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rn_user`    FOREIGN KEY (`user_id`)    REFERENCES `users` (`id`),
    CONSTRAINT `fk_rn_request` FOREIGN KEY (`request_id`) REFERENCES `purchase_requests` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE INDEX IF NOT EXISTS idx_rn_user_unread ON `restock_notifications` (`user_id`, `is_read`, `created_at`);

-- --------------------------------------------------------
-- 4. Sanity check queries — run after a test delivery to confirm the
--    chain actually reach products.stock_qty.
-- --------------------------------------------------------
-- SELECT id, product_id, stage, quantity_requested, quantity_received
-- FROM purchase_requests ORDER BY id DESC LIMIT 5;
--
-- SELECT id, name, stock_qty FROM products WHERE id = <product_id above>;
--
-- SELECT * FROM stock_movements WHERE reason='restock' ORDER BY id DESC LIMIT 5;
