<?php
ini_set("display_errors", 0);
error_reporting(0);
require_once __DIR__ . '/../../session_init.php';
session_write_close();
error_reporting(0);

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

require_once '../../db.php';

$action = $_GET['action'] ?? '';

if ($action === 'list') {
    header('Content-Type: application/json');
    try {
        $stmt = $pdo->query("SELECT id, platform, topic, item_count, created_at FROM crawls ORDER BY id DESC");
        $crawls = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(["status" => "success", "data" => $crawls]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? null;
    if ($id) {
        $stmt = $pdo->prepare("DELETE FROM crawls WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "شناسه کاوش ارسال نشده است."]);
    }
    exit;
}

if ($action === 'import') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["status" => "error", "message" => "درخواست نامعتبر است."]);
        exit;
    }

    $rawContent = '';
    $defaultTopic = 'بانک وارد شده';

    // 1. Check file upload
    if (isset($_FILES['json_file']) && $_FILES['json_file']['error'] === UPLOAD_ERR_OK) {
        $rawContent = file_get_contents($_FILES['json_file']['tmp_name']);
        $uploadedName = pathinfo($_FILES['json_file']['name'], PATHINFO_FILENAME);
        if (!empty($uploadedName)) {
            $defaultTopic = $uploadedName;
        }
    } else {
        // Check raw body or POST input
        $body = file_get_contents('php://input');
        $bodyData = json_decode($body, true);
        if ($bodyData && isset($bodyData['json_content'])) {
            $rawContent = is_string($bodyData['json_content']) ? $bodyData['json_content'] : json_encode($bodyData['json_content']);
            if (!empty($bodyData['topic'])) {
                $_POST['topic'] = $bodyData['topic'];
            }
            if (!empty($bodyData['platform'])) {
                $_POST['platform'] = $bodyData['platform'];
            }
        }
    }

    if (empty($rawContent)) {
        echo json_encode(["status" => "error", "message" => "فایل یا محتوای JSON معتبر دریافت نشد."]);
        exit;
    }

    $parsed = json_decode($rawContent, true);
    if ($parsed === null) {
        echo json_encode(["status" => "error", "message" => "فرمت فایل نامعتبر است. محتوا باید دارای ساختار استاندارد JSON باشد."]);
        exit;
    }

    // Extract items list
    $items = [];
    if (isset($parsed['type']) && $parsed['type'] === 'database_crawls_backup' && isset($parsed['crawls'])) {
        // Multi-crawl backup: import all
        $totalImported = 0;
        $totalItems = 0;
        $pdo->beginTransaction();
        $ins = $pdo->prepare("INSERT INTO crawls (platform, topic, item_count, data_json, created_at) VALUES (?, ?, ?, ?, NOW())");
        foreach ($parsed['crawls'] as $c) {
            $cItems = $c['data'] ?? ($c['data_json'] ?? []);
            $cDataStr = is_string($cItems) ? $cItems : json_encode($cItems, JSON_UNESCAPED_UNICODE);
            $cCount = intval($c['item_count'] ?? (is_array($cItems) ? count($cItems) : 0));
            $ins->execute([$c['platform'] ?? 'سفارشی', $c['topic'] ?? $defaultTopic, $cCount, $cDataStr]);
            $totalImported++;
            $totalItems += $cCount;
        }
        $pdo->commit();
        echo json_encode([
            "status" => "success",
            "message" => "تعداد $totalImported بانک اطلاعاتی ($totalItems رکورد) با موفقیت بارگزاری شدند.",
            "item_count" => $totalItems
        ]);
        exit;
    } elseif (is_array($parsed) && isset($parsed[0])) {
        $items = $parsed;
    } elseif (isset($parsed['data']) && is_array($parsed['data'])) {
        $items = $parsed['data'];
    } elseif (isset($parsed['items']) && is_array($parsed['items'])) {
        $items = $parsed['items'];
    } elseif (is_array($parsed)) {
        $items = [$parsed];
    } else {
        echo json_encode(["status" => "error", "message" => "داده‌های متناسب در فایل JSON یافت نشد."]);
        exit;
    }

    $topic = trim($_POST['topic'] ?? '');
    if (empty($topic)) {
        $topic = $defaultTopic;
    }
    $platform = trim($_POST['platform'] ?? 'سفارشی');
    if (empty($platform)) {
        $platform = 'سفارشی';
    }

    $itemCount = count($items);
    $dataJson = json_encode($items, JSON_UNESCAPED_UNICODE);

    try {
        $stmt = $pdo->prepare("INSERT INTO crawls (platform, topic, item_count, data_json, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$platform, $topic, $itemCount, $dataJson]);
        $newId = $pdo->lastInsertId();

        echo json_encode([
            "status" => "success",
            "message" => "بانک اطلاعاتی «{$topic}» با تعداد {$itemCount} رکورد با موفقیت بارگزاری شد.",
            "id" => $newId,
            "topic" => $topic,
            "item_count" => $itemCount,
            "platform" => $platform
        ]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "خطا در ثبت بانک اطلاعاتی: " . $e->getMessage()]);
    }
    exit;
}

if ($action === 'merge') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["status" => "error", "message" => "درخواست نامعتبر است."]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    $ids = $input['ids'] ?? [];
    if (!is_array($ids) || count($ids) < 2) {
        echo json_encode(["status" => "error", "message" => "برای ترکیب، لطفاً حداقل ۲ بانک اطلاعاتی را انتخاب کنید."]);
        exit;
    }

    $newTopic = trim($input['new_topic'] ?? '');
    if (empty($newTopic)) {
        echo json_encode(["status" => "error", "message" => "لطفاً یک نام دلخواه برای بانک اطلاعاتی جدید وارد کنید."]);
        exit;
    }

    $platform = trim($input['platform'] ?? 'ترکیبی');
    $removeDuplicates = !empty($input['remove_duplicates']);

    // Sanitize integer IDs
    $ids = array_map('intval', $ids);
    $inPlaceholders = implode(',', array_fill(0, count($ids), '?'));

    try {
        $stmt = $pdo->prepare("SELECT id, platform, topic, data_json FROM crawls WHERE id IN ($inPlaceholders)");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            echo json_encode(["status" => "error", "message" => "هیچ‌کدام از بانک‌های انتخاب‌شده یافت نشدند."]);
            exit;
        }

        $mergedItems = [];
        $seenPhones = [];
        $seenUrls = [];
        $duplicatesCount = 0;

        foreach ($rows as $row) {
            $items = json_decode($row['data_json'], true);
            if (!is_array($items)) continue;

            foreach ($items as $item) {
                if ($removeDuplicates) {
                    $phone = isset($item['phone']) ? trim($item['phone']) : '';
                    $url = isset($item['url']) ? trim($item['url']) : (isset($item['post_id']) ? trim($item['post_id']) : '');

                    $hasValidPhone = (!empty($phone) && !preg_match('/(hidden|none|ندارد|error|expired|xxx|\*\*\*)/i', $phone) && strlen($phone) > 5);
                    $hasValidUrl = (!empty($url));

                    $isPhoneDup = ($hasValidPhone && isset($seenPhones[$phone]));
                    $isUrlDup = ($hasValidUrl && isset($seenUrls[$url]));

                    if ($isPhoneDup || $isUrlDup) {
                        $duplicatesCount++;
                        continue;
                    }

                    if ($hasValidPhone) {
                        $seenPhones[$phone] = true;
                    }
                    if ($hasValidUrl) {
                        $seenUrls[$url] = true;
                    }
                }
                $mergedItems[] = $item;
            }
        }

        $totalItems = count($mergedItems);
        $mergedJson = json_encode($mergedItems, JSON_UNESCAPED_UNICODE);

        $ins = $pdo->prepare("INSERT INTO crawls (platform, topic, item_count, data_json, created_at) VALUES (?, ?, ?, ?, NOW())");
        $ins->execute([$platform, $newTopic, $totalItems, $mergedJson]);
        $newId = $pdo->lastInsertId();

        echo json_encode([
            "status" => "success",
            "message" => "بانک اطلاعاتی جدید «{$newTopic}» با مجموع {$totalItems} رکورد با موفقیت ایجاد شد.",
            "id" => $newId,
            "topic" => $newTopic,
            "item_count" => $totalItems,
            "duplicates_removed" => $duplicatesCount
        ]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "خطا در ترکیب بانک‌های اطلاعاتی: " . $e->getMessage()]);
    }
    exit;
}

if ($action === 'download') {
    $id = $_GET['id'] ?? null;
    $format = $_GET['format'] ?? 'json'; // json or csv
    
    if ($id) {
        $stmt = $pdo->prepare("SELECT topic, platform, data_json FROM crawls WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($row) {
            $data = json_decode($row['data_json'], true);
            $filename = $row['platform'] . "_" . preg_replace("/[^a-zA-Z0-9_\-]/", "", $row['topic']) . "_" . $id;
            
            if ($format === 'json') {
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="' . $filename . '.json"');
                echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            } elseif ($format === 'csv') {
                header('Content-Type: text/csv; charset=UTF-8');
                header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
                // BOM for UTF-8 Excel compatibility
                echo "\xEF\xBB\xBF";
                
                $output = fopen('php://output', 'w');
                if (count($data) > 0) {
                    fputcsv($output, array_keys($data[0]));
                    foreach ($data as $row_data) {
                        fputcsv($output, array_values($row_data));
                    }
                }
                fclose($output);
            }
        }
    }
    exit;
}
