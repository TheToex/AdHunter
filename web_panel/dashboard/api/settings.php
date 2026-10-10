<?php
ini_set("display_errors", 0);
error_reporting(0);
session_save_path("/var/www/sessions/adhunter");
session_start();
session_write_close();
error_reporting(0);
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

// Release session lock so concurrent requests don't hang!
session_write_close();

$action = $_GET['action'] ?? '';
$cookie_file = '/var/www/sessions/crawlers/divar/divar_cookies.json';

if ($action === 'get_divar_token') {
    if (file_exists($cookie_file)) {
        $content = file_get_contents($cookie_file);
        $data = json_decode($content, true);
        if ($data && isset($data['token'])) {
            $token = $data['token'];
            $masked = substr($token, 0, 15) . '••••••••••' . substr($token, -5);
            echo json_encode(["status" => "success", "token" => $masked]);
            exit;
        }
    }
    echo json_encode(["status" => "error", "message" => "Token not found"]);
    exit;
}

if ($action === 'save_divar_token') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (isset($data['token']) && !empty($data['token'])) {
        $cookies_dict = ["token" => $data['token']];
        $dir = dirname($cookie_file);
        if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
        @file_put_contents($cookie_file, json_encode($cookies_dict, JSON_PRETTY_PRINT));
        echo json_encode(["status" => "success"]);
        exit;
    }
    echo json_encode(["status" => "error", "message" => "Invalid token"]);
    exit;
}

if ($action === 'request_code') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $phone = $data['phone'] ?? '';
    
    if(!$phone) {
        echo json_encode(["status" => "error", "message" => "شماره موبایل نامعتبر است"]);
        exit;
    }

    $ch = curl_init('https://api.divar.ir/v5/auth/authenticate');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["phone" => $phone]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $resData = json_decode($response, true);
    if ($httpcode == 200 && isset($resData['authenticate_response'])) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "خطا در ارسال پیامک از سمت دیوار"]);
    }
    exit;
}

if ($action === 'verify_code') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $phone = $data['phone'] ?? '';
    $code = $data['code'] ?? '';
    
    if(!$phone || !$code) {
        echo json_encode(["status" => "error", "message" => "اطلاعات ناقص است"]);
        exit;
    }

    $ch = curl_init('https://api.divar.ir/v5/auth/confirm');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["phone" => $phone, "code" => $code]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $resData = json_decode($response, true);
    
    if ($httpcode == 200 && isset($resData['token'])) {
        $token = $resData['token'];
        $cookies_dict = ["token" => $token];
        $dir = dirname($cookie_file);
        if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
        @file_put_contents($cookie_file, json_encode($cookies_dict, JSON_PRETTY_PRINT));
        echo json_encode(["status" => "success"]);
    } else {
        $msg = "کد تایید اشتباه است یا منقضی شده";
        if(isset($resData['message'])) $msg = $resData['message'];
        echo json_encode(["status" => "error", "message" => $msg]);
    }
    exit;
}


if ($action === 'delete_divar_token') {
    if (file_exists($cookie_file)) {
        @unlink($cookie_file);
    }
    echo json_encode(["status" => "success"]);
    exit;
}




$bale_session_dir = '/var/www/sessions/senders/bale/';
$rubika_session_dir = '/var/www/sessions/senders/rubika/';

if ($action === 'request_rubika_code') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $phone = $data['phone'] ?? '';
    
    if(!$phone) {
        echo json_encode(["status" => "error", "message" => "شماره موبایل نامعتبر است"]);
        exit;
    }

    $ch = curl_init('http://sender:8000/api/rubika/auth/request_code');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["phone" => $phone]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $resData = json_decode($response, true);
    if ($httpcode == 200 && isset($resData['status']) && $resData['status'] === 'success') {
        echo json_encode(["status" => "success", "transaction_hash" => $resData['transaction_hash']]);
    } else {
        $msg = $resData['message'] ?? "خطا در ارسال پیامک از سمت بله";
        echo json_encode(["status" => "error", "message" => $msg]);
    }
    exit;
}

if ($action === 'verify_rubika_code') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $phone = $data['phone'] ?? '';
    $code = $data['code'] ?? '';
    $transaction_hash = $data['transaction_hash'] ?? '';
    
    if(!$phone || !$code || !$transaction_hash) {
        echo json_encode(["status" => "error", "message" => "اطلاعات ناقص است"]);
        exit;
    }

    $ch = curl_init('http://sender:8000/api/rubika/auth/verify_code');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["phone" => $phone, "code" => $code, "transaction_hash" => $transaction_hash]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $resData = json_decode($response, true);
    if ($httpcode == 200 && isset($resData['status']) && $resData['status'] === 'success') {
        echo json_encode(["status" => "success"]);
    } else {
        $msg = $resData['message'] ?? "کد تایید اشتباه است یا منقضی شده";
        echo json_encode(["status" => "error", "message" => $msg]);
    }
    exit;
}

if ($action === 'request_bale_code') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $phone = $data['phone'] ?? '';
    
    if(!$phone) {
        echo json_encode(["status" => "error", "message" => "شماره موبایل نامعتبر است"]);
        exit;
    }

    $ch = curl_init('http://sender:8000/api/bale/auth/request_code');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["phone" => $phone]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $resData = json_decode($response, true);
    if ($httpcode == 200 && isset($resData['status']) && $resData['status'] === 'success') {
        echo json_encode(["status" => "success", "transaction_hash" => $resData['transaction_hash']]);
    } else {
        $msg = $resData['message'] ?? "خطا در ارسال پیامک از سمت بله";
        echo json_encode(["status" => "error", "message" => $msg]);
    }
    exit;
}

if ($action === 'verify_bale_code') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $phone = $data['phone'] ?? '';
    $code = $data['code'] ?? '';
    $transaction_hash = $data['transaction_hash'] ?? '';
    
    if(!$phone || !$code || !$transaction_hash) {
        echo json_encode(["status" => "error", "message" => "اطلاعات ناقص است"]);
        exit;
    }

    $ch = curl_init('http://sender:8000/api/bale/auth/verify_code');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["phone" => $phone, "code" => $code, "transaction_hash" => $transaction_hash]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $resData = json_decode($response, true);
    if ($httpcode == 200 && isset($resData['status']) && $resData['status'] === 'success') {
        echo json_encode(["status" => "success"]);
    } else {
        $msg = $resData['message'] ?? "کد تایید اشتباه است یا منقضی شده";
        echo json_encode(["status" => "error", "message" => $msg]);
    }
    exit;
}


if ($action === 'get_rubika_token') {
    $files = glob($rubika_session_dir . '*_account.rp');
    if (!empty($files)) {
        echo json_encode(["status" => "success", "token" => "روبیکا متصل است"]);
        exit;
    }
    echo json_encode(["status" => "error", "message" => "نشست یافت نشد"]);
    exit;
}

if ($action === 'delete_rubika_token') {
    $files = glob($rubika_session_dir . '*_account.rp');
    foreach($files as $file) {
        @unlink($file);
    }
    echo json_encode(["status" => "success"]);
    exit;
}

if ($action === 'get_bale_token') {
    $files = glob($bale_session_dir . '*_account.bale');
    if (!empty($files)) {
        echo json_encode(["status" => "success", "token" => "بله متصل است"]);
        exit;
    }
    echo json_encode(["status" => "error", "message" => "نشست یافت نشد"]);
    exit;
}

if ($action === 'delete_bale_token') {
    $files = glob($bale_session_dir . '*_account.bale');
    foreach($files as $file) {
        @unlink($file);
    }
    echo json_encode(["status" => "success"]);
    exit;
}

if ($action === 'save_bale_token') { 
    echo json_encode(['status' => 'error', 'message' => 'ورود با توکن دستی برای بله پشتیبانی نمی‌شود. لطفاً از شماره موبایل استفاده کنید.']); 
    exit; 
}


/* -----------  WhatsApp Auth  ------------------- */
if ($action === 'request_whatsapp_code') {
    $input = file_get_contents('php://input');
    $data  = json_decode($input, true);
    $phone = $data['phone'] ?? '';

    if (!$phone) {
        echo json_encode(["status" => "error", "message" => "شماره موبایل نامعتبر است"]);
        exit;
    }

    set_time_limit(150); // allow up to 150 seconds execution
    $ch = curl_init('http://sender:8000/api/whatsapp/auth/request_code');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["phone" => $phone]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 130);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    echo $response;
    exit;
}

if ($action === 'check_whatsapp_status') {
    $ch = curl_init('http://sender:8000/api/whatsapp/auth/status');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    echo $response;
    exit;
}

if ($action === 'get_whatsapp_token') {
    $ch = curl_init('http://sender:8000/api/whatsapp/auth/check_session');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    echo $response;
    exit;
}

if ($action === 'delete_whatsapp_token') {
    $ch = curl_init('http://sender:8000/api/whatsapp/auth/logout');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    echo $response;
    exit;
}


echo json_encode(["status" => "error", "message" => "Invalid action"]);
