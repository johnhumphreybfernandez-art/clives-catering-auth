-- Add app_sessions table for serverless/Vercel PHP session persistence
USE `clives_catering`;

CREATE TABLE IF NOT EXISTS `app_sessions` (
  `session_id` VARCHAR(128) NOT NULL,
  `payload` MEDIUMTEXT NOT NULL,
  `expires_at` DATETIME NOT NULL,
  PRIMARY KEY (`session_id`),
  KEY `idx_app_sessions_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
