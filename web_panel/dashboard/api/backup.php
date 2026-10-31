<?php
ini_set("display_errors", 0);
error_reporting(0);

// Use session for auth
require_once __DIR__ . '/../../session_init.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["status" => "error", "message" => "دسترسی غیرمجاز. لطفاً وارد سیستم شوید."]);
    exit;
}

// Release session lock so download or upload does not block other requests
session_write_close();

require_once __DIR__ . '/../../db.php';

$action = $_GET['action'] ?? '';

// Config and session paths
$divar_config_file = __DIR__ . '/../../../crawlers/Divar_Crawler/crawler_settings.json';
$divar_cookie_file = '/var/www/sessions/crawlers/divar/divar_cookies.json';
$sheypoor_config_file = __DIR__ . '/../../../crawlers/Sheypoor_Crawler/crawler_settings.json';
$sheypoor_cookie_file = '/var/www/sessions/crawlers/sheypoor/sheypoor_cookies.json';
$bale_config_file = '/var/www/sessions/senders/bale/settings.json';
$rubika_config_file = '/var/www/sessions/senders/rubika/settings.json';
$whatsapp_config_file = '/var/www/sessions/senders/whatsapp/settings.json';
$proxy_settings_file = '/var/www/sessions/proxy_settings.json';
$bale_session_dir = '/var/www/sessions/senders/bale/';
$rubika_session_dir = '/var/www/sessions/senders/rubika/';

// Helper to escape SQL values
function sqlEscapeVal($pdo, $val) {
    if ($val === null) return 'NULL';
    return $pdo->quote($val);
}

// --------------------------------------------------------------------------
// 1. ACTION: DOWNLOAD FULL BACKUP (ZIP archive with database + configs + sessions)
// --------------------------------------------------------------------------
if ($action === 'download_full') {
    try {
        $tempZip = tempnam(sys_get_temp_dir(), 'adh_full_') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tempZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(["status" => "error", "message" => "خطا در ایجاد فایل فشرده بکاپ."]);
            exit;
        }

        // A. Export Database: Crawls
        $stmtCrawls = $pdo->query("SELECT id, platform, topic, item_count, data_json, created_at FROM crawls ORDER BY id ASC");
        $crawls = $stmtCrawls->fetchAll(PDO::FETCH_ASSOC);
        $zip->addFromString('database/crawls.json', json_encode($crawls, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // B. Export Database: Users
        $stmtUsers = $pdo->query("SELECT id, username, password, created_at FROM users ORDER BY id ASC");
        $users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
        $zip->addFromString('database/users.json', json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // C. Generate SQL Dump
        $sqlDump = "-- Simorix AdHunter Database Dump\n";
        $sqlDump .= "-- Export Time: " . date("Y-m-d H:i:s") . "\n\n";
        $sqlDump .= "SET NAMES utf8mb4;\n";
        $sqlDump .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

        // Table: crawls
        $sqlDump .= "-- ----------------------------\n-- Table structure for crawls\n-- ----------------------------\n";
        $sqlDump .= "CREATE TABLE IF NOT EXISTS `crawls` (\n";
        $sqlDump .= "  `id` INT AUTO_INCREMENT PRIMARY KEY,\n";
        $sqlDump .= "  `platform` VARCHAR(50) NOT NULL,\n";
        $sqlDump .= "  `topic` VARCHAR(255) NOT NULL,\n";
        $sqlDump .= "  `item_count` INT DEFAULT 0,\n";
        $sqlDump .= "  `data_json` LONGTEXT,\n";
        $sqlDump .= "  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n";
        $sqlDump .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

        if (!empty($crawls)) {
            $sqlDump .= "-- Records of crawls\n";
            foreach ($crawls as $c) {
                $pPlatform = sqlEscapeVal($pdo, $c['platform']);
                $pTopic = sqlEscapeVal($pdo, $c['topic']);
                $pCount = intval($c['item_count']);
                $pData = sqlEscapeVal($pdo, $c['data_json']);
                $pCreated = sqlEscapeVal($pdo, $c['created_at']);
                $sqlDump .= "INSERT INTO `crawls` (`platform`, `topic`, `item_count`, `data_json`, `created_at`) VALUES ($pPlatform, $pTopic, $pCount, $pData, $pCreated);\n";
            }
            $sqlDump .= "\n";
        }

        // Table: users
        $sqlDump .= "-- ----------------------------\n-- Table structure for users\n-- ----------------------------\n";
        $sqlDump .= "CREATE TABLE IF NOT EXISTS `users` (\n";
        $sqlDump .= "  `id` INT AUTO_INCREMENT PRIMARY KEY,\n";
        $sqlDump .= "  `username` VARCHAR(50) NOT NULL UNIQUE,\n";
        $sqlDump .= "  `password` VARCHAR(255) NOT NULL,\n";
        $sqlDump .= "  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n";
        $sqlDump .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

        if (!empty($users)) {
            $sqlDump .= "-- Records of users\n";
            foreach ($users as $u) {
                $pUser = sqlEscapeVal($pdo, $u['username']);
                $pPass = sqlEscapeVal($pdo, $u['password']);
                $pCreated = sqlEscapeVal($pdo, $u['created_at']);
                $sqlDump .= "INSERT INTO `users` (`username`, `password`, `created_at`) VALUES ($pUser, $pPass, $pCreated) ON DUPLICATE KEY UPDATE `password` = VALUES(`password`);\n";
            }
            $sqlDump .= "\n";
        }

        $sqlDump .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        $zip->addFromString('database/database_dump.sql', $sqlDump);

        // D. Config files
        if (file_exists($divar_config_file)) {
            $zip->addFile($divar_config_file, 'configs/divar_crawler_settings.json');
        }
        if (file_exists($divar_cookie_file)) {
            $zip->addFile($divar_cookie_file, 'configs/divar_cookies.json');
        }
        if (file_exists($sheypoor_config_file)) {
            $zip->addFile($sheypoor_config_file, 'configs/sheypoor_crawler_settings.json');
        }
        if (file_exists($sheypoor_cookie_file)) {
            $zip->addFile($sheypoor_cookie_file, 'configs/sheypoor_cookies.json');
        }
        if (file_exists($bale_config_file)) {
            $zip->addFile($bale_config_file, 'configs/bale_settings.json');
        }
        if (file_exists($rubika_config_file)) {
            $zip->addFile($rubika_config_file, 'configs/rubika_settings.json');
        }
        if (file_exists($whatsapp_config_file)) {
            $zip->addFile($whatsapp_config_file, 'configs/whatsapp_settings.json');
        }
        if (file_exists($proxy_settings_file)) {
            $zip->addFile($proxy_settings_file, 'configs/proxy_settings.json');
        }

        // E. Sender Sessions (Bale & Rubika account session files)
        $baleFiles = glob($bale_session_dir . '*_account.bale');
        if (!empty($baleFiles)) {
            foreach ($baleFiles as $bf) {
                $zip->addFile($bf, 'sessions/bale/' . basename($bf));
            }
        }
        $rubikaFiles = glob($rubika_session_dir . '*_account.rp');
        if (!empty($rubikaFiles)) {
            foreach ($rubikaFiles as $rf) {
                $zip->addFile($rf, 'sessions/rubika/' . basename($rf));
            }
        }

        // F. Manifest metadata
        $manifest = [
            "app" => "Simorix AdHunter",
            "type" => "full_backup",
            "version" => "1.0",
            "created_at" => date("Y-m-d H:i:s"),
            "server_timestamp" => time(),
            "stats" => [
                "crawls_count" => count($crawls),
                "users_count" => count($users),
                "has_divar_token" => file_exists($divar_cookie_file),
                "bale_accounts" => count($baleFiles ?: []),
                "rubika_accounts" => count($rubikaFiles ?: [])
            ]
        ];
        $zip->addFromString('backup_manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $zip->close();

        $filename = "adhunter_full_backup_" . date("Y-m-d_H-i") . ".zip";
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($tempZip));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        readfile($tempZip);
        @unlink($tempZip);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(["status" => "error", "message" => "خطا در تهیه بکاپ کامل: " . $e->getMessage()]);
        exit;
    }
}

// --------------------------------------------------------------------------
// 2. ACTION: DOWNLOAD DATABASE BACKUP (JSON export of all crawls & datasets)
// --------------------------------------------------------------------------
if ($action === 'download_database') {
    try {
        $stmt = $pdo->query("SELECT id, platform, topic, item_count, data_json, created_at FROM crawls ORDER BY id ASC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $crawlsData = [];
        $totalItems = 0;

        foreach ($rows as $row) {
            $parsedData = json_decode($row['data_json'], true);
            $cnt = intval($row['item_count']);
            if (is_array($parsedData) && $cnt === 0) {
                $cnt = count($parsedData);
            }
            $totalItems += $cnt;

            $crawlsData[] = [
                "id" => $row['id'],
                "platform" => $row['platform'],
                "topic" => $row['topic'],
                "item_count" => $cnt,
                "created_at" => $row['created_at'],
                "data" => $parsedData !== null ? $parsedData : $row['data_json']
            ];
        }

        $payload = [
            "app" => "Simorix AdHunter",
            "type" => "database_crawls_backup",
            "version" => "1.0",
            "exported_at" => date("Y-m-d H:i:s"),
            "total_crawls" => count($crawlsData),
            "total_items" => $totalItems,
            "crawls" => $crawlsData
        ];

        $filename = "adhunter_database_backup_" . date("Y-m-d_H-i") . ".json";
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(["status" => "error", "message" => "خطا در تهیه بکاپ دیتابیس: " . $e->getMessage()]);
        exit;
    }
}

// --------------------------------------------------------------------------
// 3. ACTION: RESTORE DATABASE (JSON or ZIP upload)
// --------------------------------------------------------------------------
if ($action === 'restore_database') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["status" => "error", "message" => "درخواست نامعتبر است."]);
        exit;
    }

    if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
        $err = $_FILES['backup_file']['error'] ?? 'no file';
        echo json_encode(["status" => "error", "message" => "فایل به درستی دریافت نشد (کد خطا: $err)."]);
        exit;
    }

    $uploadedFile = $_FILES['backup_file']['tmp_name'];
    $cleanBefore = isset($_POST['clean_before']) && ($_POST['clean_before'] === '1' || $_POST['clean_before'] === 'true');

    try {
        $content = file_get_contents($uploadedFile);
        $crawlsToInsert = [];

        // Check if it's a ZIP file
        $zip = new ZipArchive();
        if ($zip->open($uploadedFile) === true) {
            $jsonStr = $zip->getFromName('database/crawls.json');
            if ($jsonStr === false) {
                // Try searching for any .json file in zip
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entry = $zip->getNameIndex($i);
                    if (str_ends_with(strtolower($entry), '.json')) {
                        $jsonStr = $zip->getFromIndex($i);
                        break;
                    }
                }
            }
            $zip->close();
            if ($jsonStr) {
                $content = $jsonStr;
            }
        }

        $data = json_decode($content, true);
        if (!$data) {
            echo json_encode(["status" => "error", "message" => "ساختار فایل پشتیبان نامعتبر است یا محتوای JSON معتبر نیست."]);
            exit;
        }

        // Format detection:
        if (isset($data['type']) && $data['type'] === 'database_crawls_backup' && isset($data['crawls'])) {
            $crawlsToInsert = $data['crawls'];
        } elseif (is_array($data) && isset($data[0]['platform']) && isset($data[0]['topic'])) {
            $crawlsToInsert = $data;
        } elseif (isset($data['crawls']) && is_array($data['crawls'])) {
            $crawlsToInsert = $data['crawls'];
        } elseif (is_array($data) && count($data) > 0 && (isset($data[0]['title']) || isset($data[0]['phone']))) {
            // Raw ads array: import as a single crawl
            $crawlsToInsert = [[
                "platform" => "imported",
                "topic" => "بانک وارد شده (" . date("Y/m/d") . ")",
                "item_count" => count($data),
                "data" => $data,
                "created_at" => date("Y-m-d H:i:s")
            ]];
        } else {
            echo json_encode(["status" => "error", "message" => "داده‌های کاوش در فایل یافت نشد."]);
            exit;
        }

        $pdo->beginTransaction();

        if ($cleanBefore) {
            $pdo->exec("TRUNCATE TABLE crawls");
        }

        $insertStmt = $pdo->prepare("INSERT INTO crawls (platform, topic, item_count, data_json, created_at) VALUES (?, ?, ?, ?, ?)");
        $insertedCount = 0;
        $totalItemsCount = 0;

        foreach ($crawlsToInsert as $c) {
            $platform = !empty($c['platform']) ? $c['platform'] : 'divar';
            $topic = !empty($c['topic']) ? $c['topic'] : 'نامشخص';
            $createdAt = !empty($c['created_at']) ? $c['created_at'] : date("Y-m-d H:i:s");

            $itemsData = isset($c['data']) ? $c['data'] : (isset($c['data_json']) ? $c['data_json'] : []);
            if (is_string($itemsData)) {
                $rawJson = $itemsData;
                $decoded = json_decode($itemsData, true);
                $cnt = is_array($decoded) ? count($decoded) : intval($c['item_count'] ?? 0);
            } else {
                $rawJson = json_encode($itemsData, JSON_UNESCAPED_UNICODE);
                $cnt = is_array($itemsData) ? count($itemsData) : intval($c['item_count'] ?? 0);
            }

            $insertStmt->execute([$platform, $topic, $cnt, $rawJson, $createdAt]);
            $insertedCount++;
            $totalItemsCount += $cnt;
        }

        $pdo->commit();

        echo json_encode([
            "status" => "success",
            "message" => "عملیات بازگردانی با موفقیت انجام شد.",
            "crawls_count" => $insertedCount,
            "items_count" => $totalItemsCount
        ]);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(["status" => "error", "message" => "خطا در بازگردانی بانک اطلاعاتی: " . $e->getMessage()]);
        exit;
    }
}

// --------------------------------------------------------------------------
// 4. ACTION: RESTORE FULL BACKUP (ZIP archive)
// --------------------------------------------------------------------------
if ($action === 'restore_full') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["status" => "error", "message" => "درخواست نامعتبر است."]);
        exit;
    }

    if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
        $err = $_FILES['backup_file']['error'] ?? 'no file';
        echo json_encode(["status" => "error", "message" => "فایل بکاپ به درستی دریافت نشد (کد: $err)."]);
        exit;
    }

    $uploadedFile = $_FILES['backup_file']['tmp_name'];
    $cleanBefore = isset($_POST['clean_before']) && ($_POST['clean_before'] === '1' || $_POST['clean_before'] === 'true');
    $restoreConfigs = !isset($_POST['restore_configs']) || ($_POST['restore_configs'] === '1' || $_POST['restore_configs'] === 'true');

    $zip = new ZipArchive();
    if ($zip->open($uploadedFile) !== true) {
        echo json_encode(["status" => "error", "message" => "فایل فشرده بکاپ باز نشد یا فرمت آن ZIP نیست."]);
        exit;
    }

    try {
        $crawlsRestored = 0;
        $configsRestored = 0;
        $usersRestored = 0;

        // 1. Restore Crawls
        $crawlsJson = $zip->getFromName('database/crawls.json');
        if ($crawlsJson !== false) {
            $crawls = json_decode($crawlsJson, true);
            if (is_array($crawls)) {
                $pdo->beginTransaction();
                if ($cleanBefore) {
                    $pdo->exec("TRUNCATE TABLE crawls");
                }
                $stmt = $pdo->prepare("INSERT INTO crawls (platform, topic, item_count, data_json, created_at) VALUES (?, ?, ?, ?, ?)");
                foreach ($crawls as $c) {
                    $rawJson = is_string($c['data_json']) ? $c['data_json'] : json_encode($c['data'] ?? [], JSON_UNESCAPED_UNICODE);
                    $stmt->execute([
                        $c['platform'] ?? 'divar',
                        $c['topic'] ?? 'بدون عنوان',
                        intval($c['item_count'] ?? 0),
                        $rawJson,
                        $c['created_at'] ?? date("Y-m-d H:i:s")
                    ]);
                    $crawlsRestored++;
                }
                $pdo->commit();
            }
        }

        // 2. Restore Users (Safe merge: update password or insert if not exists)
        $usersJson = $zip->getFromName('database/users.json');
        if ($usersJson !== false) {
            $users = json_decode($usersJson, true);
            if (is_array($users)) {
                $userStmt = $pdo->prepare("INSERT INTO users (username, password, created_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE password = VALUES(password)");
                foreach ($users as $u) {
                    if (!empty($u['username']) && !empty($u['password'])) {
                        $userStmt->execute([
                            $u['username'],
                            $u['password'],
                            $u['created_at'] ?? date("Y-m-d H:i:s")
                        ]);
                        $usersRestored++;
                    }
                }
            }
        }

        // 3. Restore Configs and Sessions (if selected)
        if ($restoreConfigs) {
            // Divar Crawler Config
            $divarCfg = $zip->getFromName('configs/divar_crawler_settings.json');
            if ($divarCfg !== false) {
                @file_put_contents($divar_config_file, $divarCfg);
                $configsRestored++;
            }
            // Divar Token
            $divarCookie = $zip->getFromName('configs/divar_cookies.json');
            if ($divarCookie !== false) {
                $dir = dirname($divar_cookie_file);
                if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
                @file_put_contents($divar_cookie_file, $divarCookie);
                $configsRestored++;
            }
            // Sheypoor Crawler Config
            $sheypoorCfg = $zip->getFromName('configs/sheypoor_crawler_settings.json');
            if ($sheypoorCfg !== false) {
                $dir = dirname($sheypoor_config_file);
                if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
                @file_put_contents($sheypoor_config_file, $sheypoorCfg);
                $configsRestored++;
            }
            // Sheypoor Token
            $sheypoorCookie = $zip->getFromName('configs/sheypoor_cookies.json');
            if ($sheypoorCookie !== false) {
                $dir = dirname($sheypoor_cookie_file);
                if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
                @file_put_contents($sheypoor_cookie_file, $sheypoorCookie);
                $crawlerCookie = __DIR__ . '/../../../crawlers/Sheypoor_Crawler/sheypoor_cookies.json';
                $cDir = dirname($crawlerCookie);
                if (!is_dir($cDir)) { @mkdir($cDir, 0777, true); }
                @file_put_contents($crawlerCookie, $sheypoorCookie);
                $configsRestored++;
            }
            // Bale Settings
            $baleCfg = $zip->getFromName('configs/bale_settings.json');
            if ($baleCfg !== false) {
                $dir = dirname($bale_config_file);
                if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
                @file_put_contents($bale_config_file, $baleCfg);
                $configsRestored++;
            }
            // Rubika Settings
            $rubikaCfg = $zip->getFromName('configs/rubika_settings.json');
            if ($rubikaCfg !== false) {
                $dir = dirname($rubika_config_file);
                if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
                @file_put_contents($rubika_config_file, $rubikaCfg);
                $configsRestored++;
            }
            // WhatsApp Settings
            $whatsappCfg = $zip->getFromName('configs/whatsapp_settings.json');
            if ($whatsappCfg !== false) {
                $dir = dirname($whatsapp_config_file);
                if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
                @file_put_contents($whatsapp_config_file, $whatsappCfg);
                $configsRestored++;
            }
            // Proxy Settings
            $proxyCfg = $zip->getFromName('configs/proxy_settings.json');
            if ($proxyCfg !== false) {
                $dir = dirname($proxy_settings_file);
                if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
                @file_put_contents($proxy_settings_file, $proxyCfg);
                @chmod($proxy_settings_file, 0666);
                $configsRestored++;
            }

            // Restore Bale Sessions
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (str_starts_with($name, 'sessions/bale/') && str_ends_with($name, '.bale')) {
                    $bFileContent = $zip->getFromIndex($i);
                    $destPath = $bale_session_dir . basename($name);
                    @file_put_contents($destPath, $bFileContent);
                    $configsRestored++;
                } elseif (str_starts_with($name, 'sessions/rubika/') && str_ends_with($name, '.rp')) {
                    $rFileContent = $zip->getFromIndex($i);
                    $destPath = $rubika_session_dir . basename($name);
                    @file_put_contents($destPath, $rFileContent);
                    $configsRestored++;
                }
            }
        }

        $zip->close();

        echo json_encode([
            "status" => "success",
            "message" => "بکاپ کامل با موفقیت بازگردانی شد.",
            "stats" => [
                "crawls_restored" => $crawlsRestored,
                "users_updated" => $usersRestored,
                "configs_restored" => $configsRestored
            ]
        ]);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $zip->close();
        echo json_encode(["status" => "error", "message" => "خطا در بازگردانی بکاپ کامل: " . $e->getMessage()]);
        exit;
    }
}

echo json_encode(["status" => "error", "message" => "دستور نامعتبر است."]);
