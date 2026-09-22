<?php
require_once '../../auth.php';

header('Content-Type: application/json');

// Get the raw POST data from JS
$input = file_get_contents('php://input');
$platform = $_GET['platform'] ?? 'rubika'; // default platform

// Internal Docker URL
$internal_api_url = "http://sender:8000/api/send/" . $platform;

$ch = curl_init($internal_api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $input);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

http_response_code($httpcode ?: 500);
echo $response ?: json_encode(['message' => 'Failed to connect to internal sender service']);
?>
