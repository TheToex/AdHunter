<?php
ini_set("display_errors", 0);
error_reporting(0);
session_start();
error_reporting(0);
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$task_id = $_GET['task_id'] ?? '';
if (!$task_id || !preg_match('/^[a-zA-Z0-9\-_]+$/', $task_id)) {
    echo json_encode(["status" => "error", "message" => "Invalid task ID"]);
    exit;
}

$log_file = __DIR__ . "/../../../crawlers/tasks/{$task_id}.log";
if (file_exists($log_file)) {
    $content = file_get_contents($log_file);
    echo json_encode(["status" => "success", "logs" => $content]);
} else {
    echo json_encode(["status" => "waiting", "message" => "Log file not created yet"]);
}
