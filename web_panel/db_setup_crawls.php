<?php
require 'db.php';
try {
    $sql = "CREATE TABLE IF NOT EXISTS crawls (
        id INT AUTO_INCREMENT PRIMARY KEY,
        platform VARCHAR(50) NOT NULL,
        topic VARCHAR(255) NOT NULL,
        item_count INT DEFAULT 0,
        data_json LONGTEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Crawls table created.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
