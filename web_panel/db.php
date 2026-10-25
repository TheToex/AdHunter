<?php
$host = 'mysql'; // Docker service name
$db   = 'adhunter_db';
$user = 'adhunter_user';
$pass = 'adhunter_password';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Auto-provision schema on fresh deployment if tables do not exist
if (!defined('ADHUNTER_DB_INITIALIZED')) {
    define('ADHUNTER_DB_INITIALIZED', true);
    try {
        $pdo->exec("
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
        ");

        $adminCount = $pdo->query("SELECT COUNT(*) FROM `users` WHERE `username` = 'admin'")->fetchColumn();
        if ((int)$adminCount === 0) {
            $defaultPasswordHash = '$2y$10$1JEN69bcapDz1GMg73VOBOGQ4ird7nfmQ44/LW3a2lCfYq8DVwQAO'; // 'admin'
            $stmt = $pdo->prepare("INSERT INTO `users` (`username`, `password`) VALUES ('admin', ?)");
            $stmt->execute([$defaultPasswordHash]);
        }
    } catch (\Throwable $e) {
        error_log("Database initialization notice: " . $e->getMessage());
    }
}
