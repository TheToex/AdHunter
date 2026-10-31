<?php
ini_set("display_errors", 0);
error_reporting(0);
require_once __DIR__ . '/../../session_init.php';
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
$sheypoor_cookie_file = '/var/www/sessions/crawlers/sheypoor/sheypoor_cookies.json';
$sheypoor_local_cookie_file = __DIR__ . '/../../../sessions/crawlers/sheypoor/sheypoor_cookies.json';
$sheypoor_alt_cookie_file = '/var/www/sessions/sheypoor/sheypoor_cookies.json';
$sheypoor_alt_local_cookie_file = __DIR__ . '/../../../sessions/sheypoor/sheypoor_cookies.json';
$sheypoor_crawler_cookie_file = __DIR__ . '/../../../crawlers/Sheypoor_Crawler/sheypoor_cookies.json';
$proxy_settings_file = '/var/www/sessions/proxy_settings.json';
$proxy_local_settings_file = __DIR__ . '/../../../sessions/proxy_settings.json';

function save_sheypoor_session_data(array $data): bool {
    global $sheypoor_cookie_file, $sheypoor_local_cookie_file, $sheypoor_alt_cookie_file, $sheypoor_alt_local_cookie_file, $sheypoor_crawler_cookie_file;
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $paths = [
        $sheypoor_cookie_file,
        $sheypoor_local_cookie_file,
        $sheypoor_alt_cookie_file,
        $sheypoor_alt_local_cookie_file,
        $sheypoor_crawler_cookie_file
    ];
    $saved = false;
    foreach ($paths as $path) {
        if (!$path) continue;
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        if (@file_put_contents($path, $json) !== false) {
            @chmod($path, 0666);
            $saved = true;
        }
    }
    return $saved;
}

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

function refresh_sheypoor_token_data(array &$sessionData): bool {
    $refreshToken = $sessionData['refresh_token'] ?? '';
    if (empty($refreshToken)) {
        return false;
    }

    $ch = curl_init('https://www.sheypoor.com/api/v10.0.0/auth/refresh');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["refresh_token" => $refreshToken]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'User-Agent: Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
        'Accept: application/vnd.api+json, application/json',
        'Content-Type: application/vnd.api+json',
        'Cookie: refresh_token=' . $refreshToken,
        'X-Refresh-Token: ' . $refreshToken
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $raw_response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    if ($httpcode >= 200 && $httpcode < 300 && $raw_response) {
        $response_headers = substr($raw_response, 0, $header_size);
        $response_body = substr($raw_response, $header_size);
        $resData = json_decode($response_body, true);

        $newToken = null;
        if (is_array($resData)) {
            $newToken = $resData['data']['token'] ?? $resData['data']['access_token'] ?? $resData['token'] ?? $resData['access_token'] ?? null;
            $newRefresh = $resData['data']['refresh_token'] ?? $resData['data']['refreshToken'] ?? $resData['refresh_token'] ?? null;
            if (!empty($newRefresh)) {
                $sessionData['refresh_token'] = $newRefresh;
            }
        }
        if (!$newToken && preg_match('/Set-Cookie:\s*(?:access_token|token)=(?:Bearer\+?|Bearer%20)?([^;\r\n]+)/i', $response_headers, $m)) {
            $newToken = urldecode(trim($m[1]));
        }
        if (preg_match('/Set-Cookie:\s*refresh_token=([^;\r\n]+)/i', $response_headers, $rm)) {
            $sessionData['refresh_token'] = urldecode(trim($rm[1]));
        }

        if ($newToken) {
            if (stripos($newToken, 'Bearer ') === 0) {
                $newToken = trim(substr($newToken, 7));
            }
            $sessionData['token'] = $newToken;
            $sessionData['updated_at'] = date("Y-m-d H:i:s");
            save_sheypoor_session_data($sessionData);
            return true;
        }
    }
    return false;
}

if ($action === 'get_sheypoor_token') {
    $token = null;
    $phone = null;
    $updated_at = null;
    $sessionData = [];
    $candidates = [
        $sheypoor_cookie_file,
        $sheypoor_local_cookie_file,
        $sheypoor_alt_cookie_file,
        $sheypoor_alt_local_cookie_file,
        $sheypoor_crawler_cookie_file
    ];
    foreach ($candidates as $filePath) {
        if ($filePath && file_exists($filePath)) {
            $raw = file_get_contents($filePath);
            $data = json_decode($raw, true);
            if (is_array($data)) {
                $candToken = $data['token'] ?? $data['access_token'] ?? null;
                if (!empty($candToken)) {
                    $sessionData = $data;
                    $token = $candToken;
                    $phone = $data['phone'] ?? null;
                    $updated_at = $data['updated_at'] ?? null;
                    break;
                }
            } elseif (is_string($raw) && strlen(trim($raw)) > 15) {
                $token = trim($raw);
                $sessionData = ["token" => $token];
                break;
            }
        }
    }
    if ($token) {
        // Optional background refresh attempt if refresh token is available and token is expired
        if (!empty($sessionData['refresh_token'])) {
            $parts = explode('.', $token);
            if (count($parts) === 3) {
                $payloadJson = base64_decode(str_pad(strtr($parts[1], '-_', '+/'), strlen($parts[1]) % 4, '=', STR_PAD_RIGHT));
                $payload = json_decode($payloadJson, true);
                if (is_array($payload) && !empty($payload['exp']) && time() >= $payload['exp']) {
                    refresh_sheypoor_token_data($sessionData);
                    if (!empty($sessionData['token'])) {
                        $token = $sessionData['token'];
                        $updated_at = $sessionData['updated_at'] ?? $updated_at;
                    }
                }
            }
        }

        $masked = strlen($token) > 20 ? substr($token, 0, 10) . '••••••••••' . substr($token, -5) : '••••••••••••';

        echo json_encode([
            "status" => "success",
            "is_expired" => false,
            "token" => $masked,
            "phone" => $phone,
            "updated_at" => $updated_at
        ]);
        exit;
    }
    echo json_encode(["status" => "error", "message" => "Token not found"]);
    exit;
}

if ($action === 'save_sheypoor_token') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (isset($data['token']) && !empty(trim($data['token']))) {
        $token = trim($data['token']);
        if (stripos($token, 'Bearer ') === 0) {
            $token = trim(substr($token, 7));
        }
        $cookies_dict = [
            "token" => $token,
            "phone" => $data['phone'] ?? null,
            "updated_at" => date('Y-m-d H:i:s')
        ];
        save_sheypoor_session_data($cookies_dict);
        
        echo json_encode(["status" => "success", "message" => "توکن شیپور با موفقیت ثبت شد"]);
        exit;
    }
    echo json_encode(["status" => "error", "message" => "توکن نامعتبر است"]);
    exit;
}

if ($action === 'request_sheypoor_code') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $phone = trim($data['phone'] ?? '');

    // Normalize Persian/Arabic digits
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $phone = str_replace($persian, $english, $phone);
    $phone = str_replace($arabic, $english, $phone);
    $phone = preg_replace('/\D/', '', $phone);

    if (str_starts_with($phone, '98') && strlen($phone) === 12) {
        $phone = '0' . substr($phone, 2);
    } elseif (str_starts_with($phone, '9') && strlen($phone) === 10) {
        $phone = '0' . $phone;
    }

    if (strlen($phone) !== 11 || !str_starts_with($phone, '09')) {
        echo json_encode(["status" => "error", "message" => "شماره موبایل نامعتبر است (مثال صحیح: 09123456789)"]);
        exit;
    }

    $ch = curl_init('https://www.sheypoor.com/api/v10.0.0/auth/send');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["username" => $phone]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'User-Agent: Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
        'Accept: application/vnd.api+json',
        'Content-Type: application/vnd.api+json'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_err = curl_error($ch);
    curl_close($ch);

    if ($curl_err) {
        echo json_encode(["status" => "error", "message" => "خطا در ارتباط با سرور شیپور: " . $curl_err]);
        exit;
    }

    $resData = json_decode($response, true);
    if ($httpcode == 200 && isset($resData['success']) && $resData['success'] === true) {
        $verify_token = $resData['data']['verify']['token'] ?? '';
        echo json_encode([
            "status" => "success",
            "verify_token" => $verify_token,
            "message" => $resData['message'] ?? "کد تایید با موفقیت ارسال شد"
        ]);
    } else {
        $msg = $resData['message'] ?? "خطا در ارسال کد تایید از سمت شیپور";
        if (!empty($resData['errors']) && is_array($resData['errors'])) {
            $msg = implode(" - ", $resData['errors']);
        }
        echo json_encode(["status" => "error", "message" => $msg]);
    }
    exit;
}

if ($action === 'verify_sheypoor_code') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $phone = trim($data['phone'] ?? '');
    $code = trim($data['code'] ?? '');
    $verify_token = trim($data['verify_token'] ?? '');

    // Normalize code digits
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $code = str_replace($persian, $english, $code);
    $code = str_replace($arabic, $english, $code);
    $code = preg_replace('/\D/', '', $code);

    if (empty($code)) {
        echo json_encode(["status" => "error", "message" => "لطفاً کد تایید را وارد نمایید"]);
        exit;
    }
    if (empty($verify_token)) {
        echo json_encode(["status" => "error", "message" => "توکن اعتبارسنجی یافت نشد. لطفاً مجدداً شماره را وارد کنید."]);
        exit;
    }

    $ch = curl_init('https://www.sheypoor.com/api/v10.0.0/auth/verify');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["verification_code" => $code]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'User-Agent: Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
        'Accept: application/vnd.api+json',
        'Content-Type: application/vnd.api+json',
        'Cookie: verify_token=Bearer ' . $verify_token,
        'X-Verify-Token: ' . $verify_token
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $raw_response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $curl_err = curl_error($ch);
    curl_close($ch);

    if ($curl_err) {
        echo json_encode(["status" => "error", "message" => "خطا در برقراری ارتباط با سرور شیپور: " . $curl_err]);
        exit;
    }

    $response_headers = substr($raw_response, 0, $header_size);
    $response_body = substr($raw_response, $header_size);
    $resData = json_decode($response_body, true);

    $token = null;
    $refresh_token = null;
    // Extract token and refresh_token from response JSON data
    if (is_array($resData)) {
        if (!empty($resData['data']['token'])) {
            $token = $resData['data']['token'];
        } elseif (!empty($resData['data']['access_token'])) {
            $token = $resData['data']['access_token'];
        } elseif (!empty($resData['token'])) {
            $token = $resData['token'];
        } elseif (!empty($resData['access_token'])) {
            $token = $resData['access_token'];
        }

        $refresh_token = $resData['data']['refresh_token'] ?? $resData['data']['refreshToken'] ?? $resData['refresh_token'] ?? $resData['refreshToken'] ?? null;
    }

    // Extract cookies and tokens from Set-Cookie headers
    preg_match_all('/Set-Cookie:\s*([^;\r\n]+)/i', $response_headers, $cookieMatches);
    $allCookies = [];
    if (!empty($cookieMatches[1])) {
        foreach ($cookieMatches[1] as $c) {
            $cParts = explode('=', $c, 2);
            if (count($cParts) === 2) {
                $cName = trim($cParts[0]);
                $cVal = trim($cParts[1]);
                $allCookies[$cName] = $cVal;
                if (in_array(strtolower($cName), ['refresh_token', 'refreshtoken']) && empty($refresh_token)) {
                    $refresh_token = urldecode($cVal);
                }
                if (in_array(strtolower($cName), ['access_token', 'token']) && empty($token)) {
                    $token = urldecode($cVal);
                }
            }
        }
    }

    if (($httpcode == 200 || $httpcode == 201) && $token) {
        if (stripos($token, 'Bearer ') === 0) {
            $token = trim(substr($token, 7));
        }

        $cookies_dict = [
            "token" => $token,
            "refresh_token" => $refresh_token,
            "cookies" => $allCookies,
            "phone" => $phone,
            "updated_at" => date("Y-m-d H:i:s")
        ];
        save_sheypoor_session_data($cookies_dict);

        echo json_encode(["status" => "success", "message" => "نشست شیپور با موفقیت تایید و متصل شد"]);
        exit;
    } else {
        $msg = "کد تایید اشتباه است یا منقضی شده است";
        if (isset($resData['data']['validation_error']['verification_code'][0])) {
            $msg = $resData['data']['validation_error']['verification_code'][0];
        } elseif (isset($resData['message']) && !empty($resData['message'])) {
            $msg = $resData['message'];
        } elseif (!empty($resData['errors']) && is_array($resData['errors'])) {
            $msg = implode(" - ", $resData['errors']);
        }
        echo json_encode(["status" => "error", "message" => $msg]);
        exit;
    }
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

if ($action === 'delete_sheypoor_token') {
    $paths = [
        $sheypoor_cookie_file,
        $sheypoor_local_cookie_file,
        $sheypoor_alt_cookie_file,
        $sheypoor_alt_local_cookie_file,
        $sheypoor_crawler_cookie_file
    ];
    foreach ($paths as $p) {
        if ($p && file_exists($p)) {
            @unlink($p);
        }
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

    set_time_limit(100);
    $ch = curl_init('http://sender:8000/api/whatsapp/auth/request_code');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["phone" => $phone]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 85);
    $response = curl_exec($ch);
    $curl_err = curl_error($ch);
    curl_close($ch);
    echo $response ?: json_encode(["status" => "error", "message" => "خطا در ارتباط با سرویس واتساپ: " . ($curl_err ?: "پاسخی دریافت نشد")]);
    exit;
}

if ($action === 'check_whatsapp_status') {
    $ch = curl_init('http://sender:8000/api/whatsapp/auth/status');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 4);
    $response = curl_exec($ch);
    curl_close($ch);
    echo $response ?: json_encode(["status" => "pending"]);
    exit;
}

if ($action === 'get_whatsapp_token') {
    $ch = curl_init('http://sender:8000/api/whatsapp/auth/check_session');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 4);
    $response = curl_exec($ch);
    curl_close($ch);
    echo $response ?: json_encode(["status" => "error"]);
    exit;
}

if ($action === 'delete_whatsapp_token') {
    $ch = curl_init('http://sender:8000/api/whatsapp/auth/logout');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    $response = curl_exec($ch);
    curl_close($ch);
    echo $response ?: json_encode(["status" => "success"]);
    exit;
}

if ($action === 'reset_whatsapp_auth') {
    $ch = curl_init('http://sender:8000/api/whatsapp/auth/reset');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    $response = curl_exec($ch);
    curl_close($ch);
    echo $response ?: json_encode(["status" => "success"]);
    exit;
}

if ($action === 'get_proxy_settings') {
    $default = [
        "enabled" => false,
        "type" => "socks5",
        "host" => "127.0.0.1",
        "port" => 1080,
        "username" => "",
        "password" => "",
        "apply_whatsapp" => true,
        "updated_at" => null
    ];

    $candidates = [$proxy_settings_file, $proxy_local_settings_file];
    foreach ($candidates as $f) {
        if (file_exists($f)) {
            $data = json_decode(file_get_contents($f), true);
            if (is_array($data)) {
                $merged = array_merge($default, $data);
                echo json_encode([
                    "status" => "success",
                    "success" => true,
                    "data" => $merged,
                    "proxy" => $merged
                ]);
                exit;
            }
        }
    }

    echo json_encode([
        "status" => "success",
        "success" => true,
        "data" => $default,
        "proxy" => $default
    ]);
    exit;
}

if ($action === 'save_proxy_settings') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    if (!is_array($data)) {
        echo json_encode(["status" => "error", "success" => false, "message" => "داده‌های ارسالی نامعتبر است", "error" => "داده‌های ارسالی نامعتبر است"]);
        exit;
    }

    $proxyConfig = [
        "enabled" => !empty($data['enabled']),
        "type" => in_array(strtolower($data['type'] ?? ''), ['http', 'socks5']) ? strtolower($data['type']) : 'socks5',
        "host" => trim($data['host'] ?? '127.0.0.1'),
        "port" => intval($data['port'] ?? 1080),
        "username" => trim($data['username'] ?? ''),
        "password" => trim($data['password'] ?? ''),
        "apply_whatsapp" => true,
        "updated_at" => date("Y-m-d H:i:s")
    ];

    $encoded = json_encode($proxyConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    $written = false;
    foreach ([$proxy_settings_file, $proxy_local_settings_file] as $target) {
        $dir = dirname($target);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        if (@file_put_contents($target, $encoded) !== false) {
            @chmod($target, 0666);
            $written = true;
        }
    }

    if (!$written) {
        echo json_encode([
            "status" => "error",
            "success" => false,
            "message" => "خطا در نوشتن تنظیمات پروکسی: عدم دسترسی به دایرکتوری sessions",
            "error" => "Permission denied writing proxy settings to sessions"
        ]);
        exit;
    }

    // Notify sender container to reload WhatsApp driver with the new proxy
    $ch = curl_init('http://sender:8000/api/whatsapp/proxy/reload');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    @curl_exec($ch);
    curl_close($ch);

    echo json_encode([
        "status" => "success",
        "success" => true,
        "message" => "تنظیمات پروکسی با موفقیت ذخیره و اعمال شد.",
        "data" => $proxyConfig,
        "proxy" => $proxyConfig
    ]);
    exit;
}

if ($action === 'test_proxy') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    if (!is_array($data)) {
        echo json_encode(["status" => "error", "success" => false, "message" => "داده‌های ارسالی نامعتبر است", "error" => "داده‌های ارسالی نامعتبر است"]);
        exit;
    }

    $type = strtolower($data['type'] ?? 'socks5');
    $host = trim($data['host'] ?? '127.0.0.1');
    $port = intval($data['port'] ?? 1080);
    $user = trim($data['username'] ?? '');
    $pass = trim($data['password'] ?? '');

    if (empty($host) || $port <= 0) {
        echo json_encode(["status" => "error", "success" => false, "message" => "آدرس هاست و پورت الزامی است", "error" => "آدرس هاست و پورت الزامی است"]);
        exit;
    }

    // Inside docker, if host is 127.0.0.1 or localhost, resolve to docker gateway
    if ($host === '127.0.0.1' || $host === 'localhost') {
        $host = '172.28.0.1';
    }

    $proxyHostPort = $host . ':' . $port;
    $proxyTypeOpt = ($type === 'socks5') ? CURLPROXY_SOCKS5_HOSTNAME : CURLPROXY_HTTP;

    // Helper to probe a URL through proxy
    $probe = function($targetUrl, $timeout = 7) use ($proxyHostPort, $proxyTypeOpt, $user, $pass) {
        $ch = curl_init($targetUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false); // Don't follow redirects, receiving 200/301/302 is proof of success
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36');
        curl_setopt($ch, CURLOPT_PROXY, $proxyHostPort);
        curl_setopt($ch, CURLOPT_PROXYTYPE, $proxyTypeOpt);
        if (!empty($user)) {
            curl_setopt($ch, CURLOPT_PROXYUSERPWD, $user . ':' . $pass);
        }
        $start = microtime(true);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        $end = microtime(true);
        curl_close($ch);
        return [
            'ok' => empty($err) && $code > 0,
            'code' => $code,
            'err' => $err,
            'latency' => round(($end - $start) * 1000)
        ];
    };

    // 1. First probe general proxy connectivity via Telegram
    $tgRes = $probe('https://api.telegram.org/', 5);
    $proxyOnline = $tgRes['ok'];
    $probeLatency = $tgRes['latency'];

    if (!$proxyOnline) {
        // Fallback probe to Google
        $ggRes = $probe('https://www.google.com/', 4);
        if ($ggRes['ok']) {
            $proxyOnline = true;
            $probeLatency = $ggRes['latency'];
        }
    }

    if ($proxyOnline) {
        echo json_encode([
            "status" => "success",
            "success" => true,
            "proxy_online" => true,
            "latency" => $probeLatency,
            "latency_ms" => $probeLatency,
            "message" => "اتصال پروکسی با موفقیت برقرار شد!"
        ]);
        exit;
    }

    $errText = $tgRes['err'] ?: 'عدم دریافت پاسخ از پروکسی سرور';
    echo json_encode([
        "status" => "error",
        "success" => false,
        "proxy_online" => false,
        "message" => "خطا در اتصال به سرور پروکسی: " . $errText,
        "error" => "امکان برقراری ارتباط با پروکسی وجود ندارد (" . $errText . "). لطفاً نوع پروکسی، آدرس IP، پورت یا نام کاربری و رمز عبور را بررسی نمایید.",
        "latency" => $tgRes['latency'] ?? 0,
        "latency_ms" => $tgRes['latency'] ?? 0
    ]);
    exit;
}

echo json_encode(["status" => "error", "message" => "Invalid action"]);

