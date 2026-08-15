-- RAM-YUM STORE - real product photos for POS grid
-- Put real photo files in /pos/product-images/ named EXACTLY by SKU
-- (e.g. RN-001.jpg, SN-002.jpg). jpg/png/webp all fine - just match
-- the extension in the UPDATE below to whatever you actually saved.
-- Any SKU without a matching file falls back to _placeholder.svg
-- automatically (see pos.php onerror handler) - no broken image icons.
--   mysql -u root -p mms < product_images_migration.sql

USE `mms`;

UPDATE `products` SET `image` = CONCAT('/pos/product-images/', `sku`, '.png') WHERE `sku` IN (
  'RN-001','RN-002','RN-003','RN-004',
  'SN-001','SN-002','SN-003','SN-004',
  'BV-001','BV-002','BV-003','BV-004',
  'SC-001','SC-002','SC-003','SC-004',
  'FZ-001','FZ-002','FZ-003','FZ-004',
  'KM-001','KM-002','KM-003','KM-004'
);
