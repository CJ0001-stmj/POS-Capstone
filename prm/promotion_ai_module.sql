-- RAM-YUM STORE - AI Seasonal Promotion Engine schema
-- Additive migration on top of promotion_module.sql. Run once:
--   mysql -u root -p mms < promotion_ai_module.sql

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

USE `mms`;

-- --------------------------------------------------------
-- promotions: widen `reason` to include Gemini-detected seasonal
-- events, and add columns for non-percent deal types (Buy 1 Take 1,
-- bundle) plus which event (if any) an AI-generated promo is tied to.
-- --------------------------------------------------------
ALTER TABLE `promotions`
  MODIFY COLUMN `reason` ENUM('manual','near_expiration','slow_selling','replaced_model','seasonal_event') NOT NULL DEFAULT 'manual';

ALTER TABLE `promotions`
  ADD COLUMN IF NOT EXISTS `promo_type` ENUM('percent','buy1take1','bundle') NOT NULL DEFAULT 'percent'
      COMMENT 'percent = plain % off. buy1take1 = buy_qty get get_qty at get_discount_percent off. bundle = fixed bundle_price for the linked products together.'
      AFTER `reason`,
  ADD COLUMN IF NOT EXISTS `buy_qty` INT NOT NULL DEFAULT 1 AFTER `discount_percent`,
  ADD COLUMN IF NOT EXISTS `get_qty` INT NOT NULL DEFAULT 0 AFTER `buy_qty`,
  ADD COLUMN IF NOT EXISTS `get_discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 100.00 AFTER `get_qty`,
  ADD COLUMN IF NOT EXISTS `bundle_price` DECIMAL(10,2) NULL DEFAULT NULL AFTER `get_discount_percent`,
  ADD COLUMN IF NOT EXISTS `event_name` VARCHAR(100) NULL DEFAULT NULL
      COMMENT 'Which calendar event (see season_calendar.php) this deal was created for, if any.'
      AFTER `notes`,
  ADD COLUMN IF NOT EXISTS `ai_generated` TINYINT(1) NOT NULL DEFAULT 0
      COMMENT '1 = created by the Gemini seasonal-scan (promotion_ai_engine.php), same overwrite-on-rescan ownership as auto_generated.'
      AFTER `auto_generated`;

COMMIT;
