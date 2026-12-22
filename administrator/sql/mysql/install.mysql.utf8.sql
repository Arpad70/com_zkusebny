CREATE TABLE IF NOT EXISTS `#__zkusebny_reservations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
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
  `canceled_at` datetime NULL DEFAULT NULL,
  `cancellation_reason` varchar(255) NULL DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_slot_start` (`slot_start`),
  KEY `idx_real_end` (`real_end`),
  KEY `idx_state` (`state`),
  KEY `idx_unlock_time` (`unlock_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__zkusebny_config` (
  `key` varchar(50) NOT NULL,
  `value` varchar(255) NOT NULL,
  `description` varchar(255) NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `#__zkusebny_config` (`key`, `value`, `description`) VALUES
('packup_minutes', '15', 'Minutes for packup time after reservation ends'),
('shelly_ip', '192.168.1.100', 'IP address of Shelly device for IoT control'),
('admin_phone', '', 'Admin phone number for SMS notifications'),
('sms_enabled', '0', 'Enable SMS notifications (0/1)'),
('push_enabled', '0', 'Enable push notifications (0/1)'),
('onesignal_app_id', '', 'OneSignal App ID for push notifications'),
('onesignal_api_key', '', 'OneSignal REST API Key'),
('topsms_client_id', '', 'TopSMS API Client ID'),
('topsms_secret', '', 'TopSMS API Secret'),
('topsms_sender', '', 'TopSMS sender ID (max 11 characters)');

CREATE TABLE IF NOT EXISTS `#__zkusebny_push` (
  `user_id` int(11) NOT NULL,
  `player_id` varchar(64) NOT NULL,
  `device_type` varchar(20) DEFAULT 'web',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uk_player_id` (`player_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;