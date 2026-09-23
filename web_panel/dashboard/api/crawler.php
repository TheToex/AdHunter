<?php
require_once '../../auth.php'; // Ensure only logged-in users can trigger APIs

header('Content-Type: application/json');

$action = $_GET['action'] ?? 'start';
$internal_api_url = "http://crawler:8000/api/crawl/" . $action;

// Read JSON input from frontend
$json_input = file_get_contents('php://input');

$ch = curl_init($internal_api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $json_input);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Content-Length: ' . strlen($json_input)
]);

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

http_response_code($httpcode ?: 500);
echo $response ?: json_encode(['message' => 'Failed to connect to internal crawler service']);
?>
