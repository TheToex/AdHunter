-- Initial database schema for Simorix AdHunter
CREATE DATABASE IF NOT EXISTS `adhunter_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `adhunter_db`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `crawls` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `platform` VARCHAR(50) NOT NULL,
  `topic` VARCHAR(255) NOT NULL,
  `item_count` INT DEFAULT 0,
  `data_json` LONGTEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default administrator account (username: admin, password: admin)
INSERT INTO `users` (`username`, `password`)
VALUES ('admin', '$2y$10$1JEN69bcapDz1GMg73VOBOGQ4ird7nfmQ44/LW3a2lCfYq8DVwQAO')
ON DUPLICATE KEY UPDATE `id` = `id`;
