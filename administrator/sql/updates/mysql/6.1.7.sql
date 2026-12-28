-- 6.1.6: historie odeslaných SMS a jejich doručenek (webhook TopSMS).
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
