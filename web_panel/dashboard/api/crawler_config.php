<?php
ini_set("display_errors", 0);
error_reporting(0);
require_once __DIR__ . '/../../session_init.php';
error_reporting(0);
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

session_write_close();

$action = $_GET['action'] ?? '';
$platform = $_GET['platform'] ?? '';

$divar_config_file = __DIR__ . '/../../../crawlers/Divar_Crawler/crawler_settings.json';
$divar_cookie_file = __DIR__ . '/../../../crawlers/Divar_Crawler/divar_cookies.json';
$sheypoor_config_file = __DIR__ . '/../../../crawlers/Sheypoor_Crawler/crawler_settings.json';
$sheypoor_cookie_file = __DIR__ . '/../../../crawlers/Sheypoor_Crawler/sheypoor_cookies.json';
$sheypoor_session_file = '/var/www/sessions/crawlers/sheypoor/sheypoor_cookies.json';
$bale_config_file = '/var/www/sessions/senders/bale/settings.json';
$rubika_config_file = '/var/www/sessions/senders/rubika/settings.json';
$whatsapp_config_path = '/var/www/sessions/senders/whatsapp/settings.json';

if ($action === 'get') {
    if ($platform === 'divar') {
        $result = ["REQUEST_DELAY_SECONDS" => 1.5, "token" => ""];
        if (file_exists($divar_config_file)) {
            $config = json_decode(file_get_contents($divar_config_file), true);
            if (is_array($config) && isset($config['REQUEST_DELAY_SECONDS'])) {
                $result['REQUEST_DELAY_SECONDS'] = floatval($config['REQUEST_DELAY_SECONDS']);
            }
        }
        if (file_exists($divar_cookie_file)) {
            $cookie = json_decode(file_get_contents($divar_cookie_file), true);
            if (is_array($cookie) && isset($cookie['token'])) {
                $result['token'] = $cookie['token'];
            }
        }
        echo json_encode($result);
        exit;
    } else if ($platform === 'sheypoor') {
        $result = ["REQUEST_DELAY_SECONDS" => 1.5, "token" => ""];
        if (file_exists($sheypoor_config_file)) {
            $config = json_decode(file_get_contents($sheypoor_config_file), true);
            if (is_array($config) && isset($config['REQUEST_DELAY_SECONDS'])) {
                $result['REQUEST_DELAY_SECONDS'] = floatval($config['REQUEST_DELAY_SECONDS']);
            }
        }
        if (file_exists($sheypoor_session_file)) {
            $cookie = json_decode(file_get_contents($sheypoor_session_file), true);
            if (is_array($cookie) && isset($cookie['token'])) {
                $result['token'] = $cookie['token'];
            }
        } else if (file_exists($sheypoor_cookie_file)) {
            $cookie = json_decode(file_get_contents($sheypoor_cookie_file), true);
            if (is_array($cookie) && isset($cookie['token'])) {
                $result['token'] = $cookie['token'];
            }
        }
        echo json_encode($result);
        exit;
    } else if ($platform === 'rubika') {
        $result = ["DELAY_BETWEEN_MESSAGES" => 15.0];
        if (file_exists($rubika_config_file)) {
            $config = json_decode(file_get_contents($rubika_config_file), true);
            if (is_array($config) && isset($config['DELAY_BETWEEN_MESSAGES'])) {
                $result['DELAY_BETWEEN_MESSAGES'] = floatval($config['DELAY_BETWEEN_MESSAGES']);
            }
        }
        echo json_encode($result);
        exit;
    } else if ($platform === 'bale') {
        $result = ["DELAY_BETWEEN_MESSAGES" => 15.0];
        if (file_exists($bale_config_file)) {
            $config = json_decode(file_get_contents($bale_config_file), true);
            if (is_array($config) && isset($config['DELAY_BETWEEN_MESSAGES'])) {
                $result['DELAY_BETWEEN_MESSAGES'] = floatval($config['DELAY_BETWEEN_MESSAGES']);
            }
        }
        echo json_encode($result);
        exit;
    } else if ($platform === 'whatsapp') {
        $result = ["DELAY_BETWEEN_MESSAGES" => 15.0];
        if (file_exists($whatsapp_config_path)) {
            $config = json_decode(file_get_contents($whatsapp_config_path), true);
            if (is_array($config) && isset($config['DELAY_BETWEEN_MESSAGES'])) {
                $result['DELAY_BETWEEN_MESSAGES'] = floatval($config['DELAY_BETWEEN_MESSAGES']);
            }
        }
        echo json_encode($result);
        exit;
    } else {
        echo json_encode(["status" => "error", "message" => "Unknown platform"]);
        exit;
    }
}

if ($action === 'save') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["status" => "error", "message" => "POST req required"]);
        exit;
    }

    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if ($platform === 'divar') {
        $current = ["REQUEST_DELAY_SECONDS" => 1.5];
        if (file_exists($divar_config_file)) {
            $current = json_decode(file_get_contents($divar_config_file), true) ?: $current;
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
        exit;
    } else if ($platform === 'sheypoor') {
        $current = ["REQUEST_DELAY_SECONDS" => 1.5];
        if (file_exists($sheypoor_config_file)) {
            $current = json_decode(file_get_contents($sheypoor_config_file), true) ?: $current;
        }
        
        if (isset($data['delay']) && $data['delay'] !== "") {
            $current['REQUEST_DELAY_SECONDS'] = floatval($data['delay']);
        }
        
        $dir = dirname($sheypoor_config_file);
        @mkdir($dir, 0777, true);
        @file_put_contents($sheypoor_config_file, json_encode($current, JSON_PRETTY_PRINT));
        
        if (isset($data['token'])) {
            $cookie_data = ["token" => $data['token']];
            $sessionDir = dirname($sheypoor_session_file);
            @mkdir($sessionDir, 0777, true);
            @file_put_contents($sheypoor_session_file, json_encode($cookie_data, JSON_PRETTY_PRINT));
            @file_put_contents($sheypoor_cookie_file, json_encode($cookie_data, JSON_PRETTY_PRINT));
        }
        
        echo json_encode(["status" => "success", "message" => "تنظیمات شیپور با موفقیت ذخیره شد."]);
        exit;
    } else if ($platform === 'rubika') {
        $current = ["DELAY_BETWEEN_MESSAGES" => 15.0];
        if (file_exists($rubika_config_file)) {
            $current = json_decode(file_get_contents($rubika_config_file), true) ?: $current;
        }
        
        if (isset($data['delay']) && $data['delay'] !== "") {
            $current['DELAY_BETWEEN_MESSAGES'] = floatval($data['delay']);
        }
        
        $dir = dirname($rubika_config_file);
        @mkdir($dir, 0777, true);
        @file_put_contents($rubika_config_file, json_encode($current, JSON_PRETTY_PRINT));
        
        echo json_encode(["status" => "success", "message" => "تنظیمات روبیکا با موفقیت ذخیره شد."]);
        exit;
    } else if ($platform === 'bale') {
        $current = ["DELAY_BETWEEN_MESSAGES" => 15.0];
        if (file_exists($bale_config_file)) {
            $current = json_decode(file_get_contents($bale_config_file), true) ?: $current;
        }
        
        if (isset($data['delay']) && $data['delay'] !== "") {
            $current['DELAY_BETWEEN_MESSAGES'] = floatval($data['delay']);
        }
        
        $dir = dirname($bale_config_file);
        @mkdir($dir, 0777, true);
        @file_put_contents($bale_config_file, json_encode($current, JSON_PRETTY_PRINT));
        
        echo json_encode(["status" => "success", "message" => "تنظیمات بله با موفقیت ذخیره شد."]);
        exit;
    } else if ($platform === 'whatsapp') {
        $current = ["DELAY_BETWEEN_MESSAGES" => 15.0];
        if (file_exists($whatsapp_config_path)) {
            $current = json_decode(file_get_contents($whatsapp_config_path), true) ?: $current;
        }
        
        if (isset($data['delay']) && $data['delay'] !== "") {
            $current['DELAY_BETWEEN_MESSAGES'] = floatval($data['delay']);
        }
        
        $dir = dirname($whatsapp_config_path);
        @mkdir($dir, 0777, true);
        @file_put_contents($whatsapp_config_path, json_encode($current, JSON_PRETTY_PRINT));
        
        echo json_encode(["status" => "success", "message" => "تنظیمات واتساپ با موفقیت ذخیره شد."]);
        exit;
    } else {
        echo json_encode(["status" => "error", "message" => "Unknown platform"]);
        exit;
    }
}

echo json_encode(["status" => "error", "message" => "Invalid action"]);
