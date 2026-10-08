<?php
session_start();
ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

session_write_close();

$action = $_GET['action'] ?? '';
$divar_config_file = __DIR__ . '/../../../crawler/Divar_Crawler/crawler_settings.json';
$divar_cookie_file = __DIR__ . '/../../../crawler/Divar_Crawler/divar_cookies.json';
$bale_config_file = __DIR__ . '/../../../sender/Bale_Sender/sender_settings.json';
$rubika_config_file = __DIR__ . '/../../../sender/Rubika_Sender/sender_settings.json';

if ($action === 'get') {
    $platform = $_GET['platform'] ?? '';
$whatsapp_config_path = __DIR__ . '/../../../sender/Whatsapp_Sender/whatsapp_settings.json';
    
if ($platform === 'whatsapp') {
    if (file_exists($whatsapp_config_path)) {
        echo file_get_contents($whatsapp_config_path);
    } else {
        echo json_encode(["DELAY_BETWEEN_MESSAGES" => 15]);
    }
    exit;
}
if ($platform === 'divar') {
        $result = ["REQUEST_DELAY_SECONDS" => 1.5, "token" => ""];
        if (file_exists($divar_config_file)) {
            $config = json_decode(file_get_contents($divar_config_file), true);
            if ($config) $result['REQUEST_DELAY_SECONDS'] = $config['REQUEST_DELAY_SECONDS'] ?? 1.5;
        }
        if (file_exists($divar_cookie_file)) {
            $cookie = json_decode(file_get_contents($divar_cookie_file), true);
            if ($cookie) $result['token'] = $cookie['token'] ?? "";
        }
        echo json_encode($result);
    } else if ($platform === 'rubika') {
        $result = ["DELAY_BETWEEN_MESSAGES" => 15.0];
        if (file_exists($rubika_config_file)) {
            $config = json_decode(file_get_contents($rubika_config_file), true);
            if ($config) $result['DELAY_BETWEEN_MESSAGES'] = $config['DELAY_BETWEEN_MESSAGES'] ?? 15.0;
        }
        echo json_encode($result);
    } else if ($platform === 'rubika') {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        $current = [];
        if (file_exists($rubika_config_file)) {
            $current = json_decode(file_get_contents($rubika_config_file), true) ?: [];
        }
        
        if (isset($data['delay']) && $data['delay'] !== "") {
            $current['DELAY_BETWEEN_MESSAGES'] = floatval($data['delay']);
        }
        
        $dir = dirname($rubika_config_file);
        @mkdir($dir, 0777, true);
        @file_put_contents($rubika_config_file, json_encode($current, JSON_PRETTY_PRINT));
        
        echo json_encode(["status" => "success", "message" => "تنظیمات روبیکا با موفقیت ذخیره شد."]);
    } else 
if ($platform === 'whatsapp') {
    $dir = dirname($whatsapp_config_path);
    if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
    @file_put_contents($whatsapp_config_path, json_encode($data, JSON_PRETTY_PRINT));
    echo json_encode(["status" => "success"]);
    exit;
}
if ($platform === 'bale') {
        $result = ["DELAY_BETWEEN_MESSAGES" => 15.0];
        if (file_exists($bale_config_file)) {
            $config = json_decode(file_get_contents($bale_config_file), true);
            if ($config) $result['DELAY_BETWEEN_MESSAGES'] = $config['DELAY_BETWEEN_MESSAGES'] ?? 15.0;
        }
        echo json_encode($result);
    } else {
        echo json_encode(["status" => "error", "message" => "Unknown platform"]);
    }
    exit;
}

if ($action === 'save') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["status" => "error", "message" => "POST req required"]);
        exit;
    }
    $platform = $_GET['platform'] ?? '';
$whatsapp_config_path = __DIR__ . '/../../../sender/Whatsapp_Sender/whatsapp_settings.json';
    
if ($platform === 'whatsapp') {
    if (file_exists($whatsapp_config_path)) {
        echo file_get_contents($whatsapp_config_path);
    } else {
        echo json_encode(["DELAY_BETWEEN_MESSAGES" => 15]);
    }
    exit;
}
if ($platform === 'divar') {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        $current = [];
        if (file_exists($divar_config_file)) {
            $current = json_decode(file_get_contents($divar_config_file), true) ?: [];
        }
        
        if (isset($data['delay']) && $data['delay'] !== "") {
            $current['REQUEST_DELAY_SECONDS'] = floatval($data['delay']);
        }
        
        $dir = dirname($divar_config_file);
        @mkdir($dir, 0777, true);
        @file_put_contents($divar_config_file, json_encode($current, JSON_PRETTY_PRINT));
        
        if (isset($data['token'])) {
            $cookie_data = ["token" => $data['token']];
            @file_put_contents($divar_cookie_file, json_encode($cookie_data, JSON_PRETTY_PRINT));
        }
        
        echo json_encode(["status" => "success", "message" => "تنظیمات دیوار با موفقیت ذخیره شد."]);
    } else if ($platform === 'rubika') {
        $result = ["DELAY_BETWEEN_MESSAGES" => 15.0];
        if (file_exists($rubika_config_file)) {
            $config = json_decode(file_get_contents($rubika_config_file), true);
            if ($config) $result['DELAY_BETWEEN_MESSAGES'] = $config['DELAY_BETWEEN_MESSAGES'] ?? 15.0;
        }
        echo json_encode($result);
    } else if ($platform === 'rubika') {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        $current = [];
        if (file_exists($rubika_config_file)) {
            $current = json_decode(file_get_contents($rubika_config_file), true) ?: [];
        }
        
        if (isset($data['delay']) && $data['delay'] !== "") {
            $current['DELAY_BETWEEN_MESSAGES'] = floatval($data['delay']);
        }
        
        $dir = dirname($rubika_config_file);
        @mkdir($dir, 0777, true);
        @file_put_contents($rubika_config_file, json_encode($current, JSON_PRETTY_PRINT));
        
        echo json_encode(["status" => "success", "message" => "تنظیمات روبیکا با موفقیت ذخیره شد."]);
    } else 
if ($platform === 'whatsapp') {
    $dir = dirname($whatsapp_config_path);
    if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
    @file_put_contents($whatsapp_config_path, json_encode($data, JSON_PRETTY_PRINT));
    echo json_encode(["status" => "success"]);
    exit;
}
if ($platform === 'bale') {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        $current = [];
        if (file_exists($bale_config_file)) {
            $current = json_decode(file_get_contents($bale_config_file), true) ?: [];
        }
        
        if (isset($data['delay']) && $data['delay'] !== "") {
            $current['DELAY_BETWEEN_MESSAGES'] = floatval($data['delay']);
        }
        
        $dir = dirname($bale_config_file);
        @mkdir($dir, 0777, true);
        @file_put_contents($bale_config_file, json_encode($current, JSON_PRETTY_PRINT));
        
        echo json_encode(["status" => "success", "message" => "تنظیمات بله با موفقیت ذخیره شد."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Unknown platform"]);
    }
    exit;
}
