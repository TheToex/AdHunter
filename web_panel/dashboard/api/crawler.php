<?php
require_once '../../auth.php'; // Ensure only logged-in users can trigger APIs

header('Content-Type: application/json');

// Get the action from the request
$action = $_GET['action'] ?? 'start';

// Define the internal Docker URL for the Python Crawler service
// The hostname "crawler" comes from the docker-compose service name
$internal_api_url = "http://crawler:8000/api/crawl/" . $action;

// Initialize cURL to forward the request to the Python microservice
$ch = curl_init($internal_api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

http_response_code($httpcode ?: 500);
echo $response ?: json_encode(['message' => 'Failed to connect to internal crawler service']);
?>
