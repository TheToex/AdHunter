<?php
require_once '../../auth.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$taskId = $input['task_id'] ?? '';
$type = $input['type'] ?? 'crawler';

if (!$taskId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing task_id']);
    exit;
}

$dir = $type === 'sender' ? __DIR__ . '/../../../senders/tasks' : __DIR__ . '/../../../crawlers/tasks';
$file = $dir . '/' . $taskId . '.log';

if (file_exists($file)) {
    $msg = $type === 'sender' ? "\n[System] Sending finished (Stopped by user!)\n" : "\n[System] Crawling finished (Stopped by user!)\n";
    file_put_contents($file, $msg, FILE_APPEND);
    echo json_encode(['status' => 'success']);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Log file not found']);
}
