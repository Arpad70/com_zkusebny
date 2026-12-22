-- 6.0.2: platby přes Comgate a přístup QR kódem.

ALTER TABLE `#__zkusebny_reservations`
  ADD COLUMN `price` decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `notified`,
  ADD COLUMN `payment_status` tinyint(1) NOT NULL DEFAULT 0 AFTER `price`,
  ADD COLUMN `payment_deadline` datetime NULL DEFAULT NULL AFTER `payment_status`,
  ADD COLUMN `payment_trans_id` varchar(32) NULL DEFAULT NULL AFTER `payment_deadline`,
  ADD COLUMN `payment_redirect` varchar(255) NULL DEFAULT NULL AFTER `payment_trans_id`,
  ADD COLUMN `paid_at` datetime NULL DEFAULT NULL AFTER `payment_redirect`,
  ADD COLUMN `access_code` char(64) NULL DEFAULT NULL AFTER `paid_at`,
  ADD COLUMN `access_sent` tinyint(1) NOT NULL DEFAULT 0 AFTER `access_code`,
  ADD COLUMN `unlocked_at` datetime NULL DEFAULT NULL AFTER `access_sent`,
  ADD KEY `idx_payment` (`payment_status`, `payment_deadline`),
  ADD KEY `idx_trans_id` (`payment_trans_id`),
  ADD UNIQUE KEY `uk_access_code` (`access_code`);

-- Rezervace z doby před platbami považujeme za zaplacené (QR kód se jim negeneruje automaticky).
UPDATE `#__zkusebny_reservations` SET `payment_status` = 1, `access_sent` = 1;

INSERT IGNORE INTO `#__zkusebny_config` (`key`, `value`, `description`) VALUES
('price_per_hour', '0', 'Price per hour in CZK (0 = free, no payment)'),
('payment_timeout_minutes', '30', 'Unpaid reservations are cancelled after this many minutes'),
('comgate_merchant', '', 'Comgate merchant ID'),
('comgate_secret', '', 'Comgate secret'),
('comgate_test', '1', 'Comgate test mode (0/1)'),
('access_before_minutes', '10', 'QR code is valid this many minutes before the reservation starts'),
('reader_api_key', '', 'Shared key of the QR reader for the access API');
