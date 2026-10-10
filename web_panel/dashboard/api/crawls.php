<?php
ini_set("display_errors", 0);
error_reporting(0);
session_save_path("/var/www/sessions/adhunter");
session_start();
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
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? null;
    if ($id) {
        $stmt = $pdo->prepare("DELETE FROM crawls WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "No ID provided"]);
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
