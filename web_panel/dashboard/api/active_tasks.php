<?php
header('Content-Type: application/json');

$crawls = [];
$sends = [];

function getTasksFromDir($dir, $type) {
    $tasks = [];
    if (!is_dir($dir)) return $tasks;
    $files = glob($dir . '/*.log');
    foreach ($files as $file) {
        $taskId = basename($file, '.log');
        $content = file_get_contents($file);
        
        $status = 'running';
        $stopFile = $dir . '/' . $taskId . '.stop';
        if (
            file_exists($stopFile) ||
            strpos($content, '[System] Crawling finished') !== false || 
            strpos($content, '[System] Sending finished') !== false ||
            strpos($content, 'عملیات ارسال به پایان رسید') !== false ||
            strpos($content, 'Stopped by user') !== false ||
            strpos($content, 'cleared by user') !== false
        ) {
            $status = 'finished';
        } elseif (strpos($content, 'failed!') !== false || strpos($content, '[Error]') !== false) {
            if (strpos($content, 'finished') === false && strpos($content, 'پایان رسید') === false) {
                // It might just have an error inside but still running, or aborted
                if (strpos($content, '[System] Crawling failed!') !== false || strpos($content, '[System] Sending failed!') !== false) {
                    $status = 'error';
                }
            }
        }

        // If file is older than 30 minutes and hasn't finished, it's stale
        if ($status === 'running' && filemtime($file) < (time() - 1800)) {
            $status = 'finished';
        }
        
        // Extract task name from the first line or known pattern
        $name = "Task $taskId";
        if (preg_match('/Starting (.+?) for/i', $content, $m)) {
            $crawlerTarget = $m[1];
            if (stripos($crawlerTarget, 'divar') !== false) {
                $name = "کاوش دیوار";
            } elseif (stripos($crawlerTarget, 'sheypoor') !== false) {
                $name = "کاوش شیپور";
            } else {
                $name = "کاوش: " . $crawlerTarget;
            }
        } elseif (preg_match('/Sending bulk to (\d+) numbers on (.+?)\.\.\./', $content, $m)) {
            $name = "ارسال گروهی " . ucfirst($m[2]);
        }
        
        $tasks[$taskId] = [
            'id' => $taskId,
            'name' => $name,
            'status' => $status,
            'type' => $type
        ];
    }
    return $tasks;
}

$crawls = getTasksFromDir(__DIR__ . '/../../../crawlers/tasks', 'crawler');
$sends = getTasksFromDir(__DIR__ . '/../../../senders/tasks', 'sender');

echo json_encode(['status' => 'success', 'tasks' => array_merge($crawls, $sends)]);
