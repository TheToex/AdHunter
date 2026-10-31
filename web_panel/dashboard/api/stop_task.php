<?php
require_once '../../auth.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$taskId = $input['task_id'] ?? '';
$type = $input['type'] ?? 'crawler';
$clear = !empty($input['clear']);

$dir = $type === 'sender' ? __DIR__ . '/../../../senders/tasks' : __DIR__ . '/../../../crawlers/tasks';

if ($clear) {
    if (is_dir($dir)) {
        $files = glob($dir . '/*.log');
        foreach ($files as $f) {
            $c = @file_get_contents($f);
            if ($c !== false && strpos($c, 'finished') === false && strpos($c, 'پایان رسید') === false && strpos($c, 'Stopped by user') === false) {
                @file_put_contents($f, "\n[System] Sending finished (Stopped and cleared by user!)\n", FILE_APPEND);
            }
            $base = basename($f, '.log');
            @file_put_contents($dir . '/' . $base . '.stop', 'stop');
        }
    }
    echo json_encode(['status' => 'success', 'cleared' => true]);
    exit;
}

if (!$taskId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing task_id']);
    exit;
}

$file = $dir . '/' . $taskId . '.log';
$stopFile = $dir . '/' . $taskId . '.stop';

if (file_exists($file)) {
    $msg = $type === 'sender' ? "\n[System] Sending finished (Stopped by user!)\n" : "\n[System] Crawling finished (Stopped by user!)\n";
    file_put_contents($file, $msg, FILE_APPEND);
    @file_put_contents($stopFile, 'stop');
    echo json_encode(['status' => 'success']);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Log file not found']);
}
