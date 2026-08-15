-- Run once against your database. Adds the two columns the new
-- VAT breakdown needs (net_amount = vatable sale, vat_amount = VAT
-- portion). Prices stay VAT-inclusive; total is unchanged.

ALTER TABLE pending_orders
    ADD COLUMN net_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER discount,
    ADD COLUMN vat_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER net_amount;

ALTER TABLE reservations
    ADD COLUMN net_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER discount,
    ADD COLUMN vat_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER net_amount;
