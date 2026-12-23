CREATE TABLE IF NOT EXISTS `#__zkusebny_reservations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `slot_start` datetime NOT NULL,
  `slot_end` datetime NOT NULL,
  `paid_hours` tinyint(2) NOT NULL DEFAULT 1,
  `unlock_time` datetime DEFAULT NULL,
  `real_end` datetime DEFAULT NULL,
  `state` tinyint(1) NOT NULL DEFAULT 1,
  `notes` text NULL DEFAULT NULL,
  `reminded` tinyint(1) NOT NULL DEFAULT 0,
  `start_notified` tinyint(1) NOT NULL DEFAULT 0,
  `notified` tinyint(1) NOT NULL DEFAULT 0,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` tinyint(1) NOT NULL DEFAULT 0,
  `payment_deadline` datetime NULL DEFAULT NULL,
  `payment_trans_id` varchar(32) NULL DEFAULT NULL,
  `payment_redirect` varchar(255) NULL DEFAULT NULL,
  `paid_at` datetime NULL DEFAULT NULL,
  `access_code` char(64) NULL DEFAULT NULL,
  `access_sent` tinyint(1) NOT NULL DEFAULT 0,
  `unlocked_at` datetime NULL DEFAULT NULL,
  `canceled_at` datetime NULL DEFAULT NULL,
  `cancellation_reason` varchar(255) NULL DEFAULT NULL,
  `created_at` datetime NULL DEFAULT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_room_slot` (`room_id`, `state`, `slot_start`, `slot_end`),
  KEY `idx_slot_start` (`slot_start`),
  KEY `idx_real_end` (`real_end`),
  KEY `idx_state` (`state`),
  KEY `idx_unlock_time` (`unlock_time`),
  KEY `idx_payment` (`payment_status`, `payment_deadline`),
  KEY `idx_trans_id` (`payment_trans_id`),
  UNIQUE KEY `uk_access_code` (`access_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__zkusebny_config` (
  `key` varchar(50) NOT NULL,
  `value` varchar(255) NOT NULL,
  `description` varchar(255) NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `#__zkusebny_config` (`key`, `value`, `description`) VALUES
('packup_minutes', '15', 'Minutes for packup time after reservation ends'),
('admin_phone', '', 'Admin phone number for SMS notifications'),
('sms_enabled', '0', 'Enable SMS notifications (0/1)'),
('push_enabled', '0', 'Enable push notifications (0/1)'),
('onesignal_app_id', '', 'OneSignal App ID for push notifications'),
('onesignal_api_key', '', 'OneSignal REST API Key'),
('topsms_client_id', '', 'TopSMS API Client ID'),
('topsms_secret', '', 'TopSMS API Secret'),
('topsms_sender', '', 'TopSMS sender ID (max 11 characters)'),
('price_per_hour', '0', 'Price per hour in CZK (0 = free, no payment)'),
('payment_timeout_minutes', '30', 'Unpaid reservations are cancelled after this many minutes'),
('comgate_merchant', '', 'Comgate merchant ID'),
('comgate_secret', '', 'Comgate secret'),
('comgate_test', '1', 'Comgate test mode (0/1)'),
('access_before_minutes', '10', 'QR code is valid this many minutes before the reservation starts');

CREATE TABLE IF NOT EXISTS `#__zkusebny_push` (
  `user_id` int(11) NOT NULL,
  `player_id` varchar(64) NOT NULL,
  `device_type` varchar(20) DEFAULT 'web',
  `created_at` datetime NULL DEFAULT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uk_player_id` (`player_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__zkusebny_locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `street` varchar(255) NOT NULL DEFAULT '',
  `city` varchar(100) NOT NULL DEFAULT '',
  `zip` varchar(20) NOT NULL DEFAULT '',
  `description` text NULL DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `ordering` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_published` (`published`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__zkusebny_rooms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `location_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NULL DEFAULT NULL,
  `price_per_hour` decimal(10,2) NULL DEFAULT NULL,
  `packup_minutes` int(11) NULL DEFAULT NULL,
  `shelly_ip` varchar(255) NOT NULL DEFAULT '',
  `reader_key` varchar(64) NOT NULL DEFAULT '',
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `ordering` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_location` (`location_id`),
  KEY `idx_published` (`published`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `#__zkusebny_locations` (`id`, `title`) VALUES (1, 'Hlavní pobočka');
INSERT INTO `#__zkusebny_rooms` (`id`, `location_id`, `title`) VALUES (1, 1, 'Zkušebna 1');

-- Odeslané SMS a stav jejich doručení (webhook TopSMS)
CREATE TABLE IF NOT EXISTS `#__zkusebny_sms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reservation_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `topsms_id` varchar(64) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'sent',
  `error_code` varchar(50) DEFAULT NULL,
  `error_message` varchar(255) DEFAULT NULL,
  `sms_count` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `status_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_reservation` (`reservation_id`),
  KEY `idx_topsms_id` (`topsms_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
