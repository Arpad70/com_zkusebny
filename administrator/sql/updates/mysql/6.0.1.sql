-- Doplnění schématu z 6.0.0 na 6.0.1.
-- Spouští se jen při aktualizaci instalace se schématem 6.0.0; nová instalace použije install.mysql.utf8.sql.

ALTER TABLE `#__zkusebny_reservations`
  ADD COLUMN `notes` text NULL DEFAULT NULL AFTER `state`,
  ADD COLUMN `reminded` tinyint(1) NOT NULL DEFAULT 0 AFTER `notes`,
  ADD COLUMN `start_notified` tinyint(1) NOT NULL DEFAULT 0 AFTER `reminded`,
  ADD COLUMN `notified` tinyint(1) NOT NULL DEFAULT 0 AFTER `start_notified`,
  ADD COLUMN `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_slot_start` (`slot_start`),
  ADD KEY `idx_real_end` (`real_end`),
  ADD KEY `idx_state` (`state`),
  ADD KEY `idx_unlock_time` (`unlock_time`);

ALTER TABLE `#__zkusebny_config`
  ADD COLUMN `description` varchar(255) NULL DEFAULT NULL;

INSERT IGNORE INTO `#__zkusebny_config` (`key`, `value`, `description`) VALUES
('admin_phone', '', 'Admin phone number for SMS notifications'),
('sms_enabled', '0', 'Enable SMS notifications (0/1)'),
('push_enabled', '0', 'Enable push notifications (0/1)'),
('onesignal_app_id', '', 'OneSignal App ID for push notifications'),
('onesignal_api_key', '', 'OneSignal REST API Key'),
('topsms_client_id', '', 'TopSMS API Client ID'),
('topsms_secret', '', 'TopSMS API Secret'),
('topsms_sender', '', 'TopSMS sender ID (max 11 characters)');

ALTER TABLE `#__zkusebny_push`
  ADD COLUMN `device_type` varchar(20) DEFAULT 'web',
  ADD COLUMN `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD UNIQUE KEY `uk_player_id` (`player_id`);
