-- 6.1.0: více zkušeben na více pobočkách (adresách).
-- Z dosavadního nastavení vznikne výchozí pobočka a zkušebna, ke které se přiřadí všechny rezervace.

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

INSERT INTO `#__zkusebny_rooms` (`id`, `location_id`, `title`, `shelly_ip`, `reader_key`)
SELECT 1, 1, 'Zkušebna 1',
  COALESCE((SELECT `value` FROM `#__zkusebny_config` WHERE `key` = 'shelly_ip'), ''),
  COALESCE((SELECT `value` FROM `#__zkusebny_config` WHERE `key` = 'reader_api_key'), '');

ALTER TABLE `#__zkusebny_reservations`
  ADD COLUMN `room_id` int(11) NOT NULL DEFAULT 1 AFTER `user_id`,
  ADD KEY `idx_room_slot` (`room_id`, `state`, `slot_start`, `slot_end`);

ALTER TABLE `#__zkusebny_reservations` ALTER COLUMN `room_id` DROP DEFAULT;

DELETE FROM `#__zkusebny_config` WHERE `key` IN ('shelly_ip', 'reader_api_key');
