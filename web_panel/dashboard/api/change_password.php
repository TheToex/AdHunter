<?php
ini_set("display_errors", 0);
error_reporting(0);
session_save_path("/var/www/sessions/adhunter");
session_start();
error_reporting(0);
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit;
}

require '../../db.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

$current_password = $data['current_password'] ?? '';
$new_password = $data['new_password'] ?? '';

if (empty($current_password) || empty($new_password)) {
    echo json_encode(["status" => "error", "message" => "تمامی فیلدها الزامی هستند"]);
    exit;
}

if (strlen($new_password) < 5) {
    echo json_encode(["status" => "error", "message" => "رمز عبور جدید باید حداقل ۵ کاراکتر باشد"]);
    exit;
}

$user_id = $_SESSION['user_id'] ?? 1;

try {
    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($current_password, $user['password'])) {
        echo json_encode(["status" => "error", "message" => "رمز عبور فعلی اشتباه است"]);
        exit;
    }
    
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $update = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
    $update->execute([$new_hash, $user_id]);
    
    echo json_encode(["status" => "success", "message" => "رمز عبور با موفقیت تغییر کرد"]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "خطای دیتابیس"]);
}
