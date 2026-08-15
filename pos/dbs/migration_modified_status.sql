-- Run before deploying the code changes below.

-- 1. Allow 'modified' as a sale status alongside completed/voided.
--    If `status` is ENUM, alter it directly. If it's VARCHAR, skip this.
ALTER TABLE sales
    MODIFY COLUMN status ENUM('completed','voided','modified') NOT NULL DEFAULT 'completed';

-- 2. Track who modified a sale and when (mirrors voided_by / voided_at).
ALTER TABLE sales
    ADD COLUMN modified_by INT NULL AFTER voided_at,
    ADD COLUMN modified_at DATETIME NULL AFTER modified_by,
    ADD CONSTRAINT fk_sales_modified_by FOREIGN KEY (modified_by) REFERENCES users(id);

-- 3. Two new stock_movements reasons used by the recreate flow:
--    'modify_reversal' (give back stock from the items being replaced)
--    'modify'          (deduct stock for the new items on the same sale)
--    If `reason` is ENUM, extend it. If VARCHAR, skip this.
ALTER TABLE stock_movements
    MODIFY COLUMN reason ENUM('sale','void','restock','modify','modify_reversal') NOT NULL;
