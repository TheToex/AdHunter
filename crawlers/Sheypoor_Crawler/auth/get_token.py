import os
import json
import base64
import time
import logging
import re
import urllib.request
import urllib.error

logger = logging.getLogger(__name__)

# مسیرهای محتمل برای کوکی‌ها و توکن شیپور
TOKEN_FILE_CANDIDATES = [
    "/sessions/crawlers/sheypoor/sheypoor_cookies.json",
    "/sessions/sheypoor/sheypoor_cookies.json",
    "/var/www/sessions/crawlers/sheypoor/sheypoor_cookies.json",
    "/var/www/sessions/sheypoor/sheypoor_cookies.json",
    os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "sessions", "crawlers", "sheypoor", "sheypoor_cookies.json"),
    os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "sessions", "sheypoor", "sheypoor_cookies.json"),
    os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "sheypoor_cookies.json"),
]

def is_jwt_expired(token: str, margin_seconds: int = 60) -> bool:
    """بررسی منقضی بودن توکن JWT شیپور بر اساس فیلد exp با در نظر گرفتن حاشیه اطمینان"""
    try:
        parts = token.split(".")
        if len(parts) == 3:
            payload_b64 = parts[1]
            payload_b64 += "=" * ((4 - len(payload_b64) % 4) % 4)
            payload_json = base64.b64decode(payload_b64).decode("utf-8")
            payload = json.loads(payload_json)
            exp = payload.get("exp")
            if exp and (time.time() + margin_seconds) >= exp:
                return True
    except Exception:
        pass
    return False

def save_sheypoor_session_to_disk(data: dict):
    """ذخیره اطلاعات سشن در تمامی مسیرهای پیکربندی شده"""
    content = json.dumps(data, indent=4, ensure_ascii=False)
    for path in TOKEN_FILE_CANDIDATES:
        try:
            d = os.path.dirname(path)
            if d:
                os.makedirs(d, exist_ok=True)
            with open(path, "w", encoding="utf-8") as f:
                f.write(content)
            try:
                os.chmod(path, 0o666)
            except Exception:
                pass
        except Exception:
            pass

def refresh_sheypoor_token(refresh_token: str, phone: str = "", existing_data: dict = None) -> dict:
    """دریافت توکن دسترسی جدید از سرور شیپور با استفاده از refresh_token"""
    if not refresh_token:
        return {}

    url = "https://www.sheypoor.com/api/v10.0.0/auth/refresh"
    payload = json.dumps({"refresh_token": refresh_token}).encode("utf-8")
    headers = {
        "User-Agent": "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36",
        "Accept": "application/vnd.api+json, application/json",
        "Content-Type": "application/vnd.api+json",
        "Cookie": f"refresh_token={refresh_token}",
        "X-Refresh-Token": refresh_token
    }

    try:
        req = urllib.request.Request(url, data=payload, headers=headers, method="POST")
        with urllib.request.urlopen(req, timeout=15) as resp:
            raw_body = resp.read().decode("utf-8")
            res_data = json.loads(raw_body)
            new_token = None
            if isinstance(res_data, dict):
                data_field = res_data.get("data")
                if isinstance(data_field, dict):
                    new_token = data_field.get("token") or data_field.get("access_token")
                    new_refresh = data_field.get("refresh_token") or data_field.get("refreshToken")
                    if new_refresh:
                        refresh_token = new_refresh
                if not new_token:
                    new_token = res_data.get("token") or res_data.get("access_token")

            # Check Set-Cookie headers
            set_cookie_headers = resp.headers.get_all("Set-Cookie") or []
            for cookie in set_cookie_headers:
                if "refresh_token=" in cookie:
                    m = re.search(r'refresh_token=([^;\r\n]+)', cookie)
                    if m:
                        refresh_token = m.group(1).strip()
                if "access_token=" in cookie or "token=" in cookie:
                    m = re.search(r'(?:access_token|token)=(?:Bearer\+?|Bearer%20)?([^;\r\n]+)', cookie)
                    if m and not new_token:
                        new_token = m.group(1).strip()

            if new_token:
                if new_token.lower().startswith("bearer "):
                    new_token = new_token[7:].strip()

                save_data = dict(existing_data) if existing_data else {}
                save_data["token"] = new_token
                save_data["refresh_token"] = refresh_token
                if phone:
                    save_data["phone"] = phone
                save_data["updated_at"] = time.strftime("%Y-%m-%d %H:%M:%S")

                save_sheypoor_session_to_disk(save_data)
                logger.info("Successfully refreshed Sheypoor session token automatically.")
                return save_data
    except Exception as e:
        logger.warning("Failed to refresh Sheypoor session token: %s", e)
    return {}

def get_token_status(auto_refresh: bool = True) -> dict:
    """دریافت وضعیت کامل توکن (وجود، انقضا و شماره ثبت‌شده) با قابلیت تمدید خودکار"""
    for file_path in TOKEN_FILE_CANDIDATES:
        if os.path.exists(file_path):
            try:
                with open(file_path, "r", encoding="utf-8") as f:
                    data = json.load(f)
                    token = ""
                    refresh_token = ""
                    phone = ""
                    if isinstance(data, dict):
                        token = data.get("token") or data.get("access_token") or ""
                        refresh_token = data.get("refresh_token") or data.get("refreshToken") or ""
                        phone = data.get("phone", "")
                    elif isinstance(data, str):
                        token = data.strip()

                    if token:
                        if token.lower().startswith("bearer "):
                            token = token[7:].strip()
                        expired = is_jwt_expired(token)

                        # Auto-refresh if expired and refresh_token available
                        if expired and auto_refresh and refresh_token:
                            refreshed_data = refresh_sheypoor_token(refresh_token, phone, data if isinstance(data, dict) else None)
                            if refreshed_data and refreshed_data.get("token"):
                                token = refreshed_data["token"]
                                expired = is_jwt_expired(token)

                        return {
                            "token": token,
                            "refresh_token": refresh_token,
                            "phone": phone,
                            "expired": expired,
                            "valid": bool(token),
                            "file": file_path
                        }
            except Exception as e:
                logger.warning("Error reading token file %s: %s", file_path, e)
    return {"token": "", "refresh_token": "", "phone": "", "expired": False, "valid": False, "file": None}

def load_token(allow_expired: bool = True, force_refresh: bool = False) -> str:
    """بارگزاری توکن شیپور از فایل‌های سشن ذخیره شده با تمدید خودکار در صورت نیاز"""
    status = get_token_status(auto_refresh=True)
    if force_refresh and status.get("refresh_token"):
        refreshed = refresh_sheypoor_token(status["refresh_token"], status.get("phone", ""))
        if refreshed and refreshed.get("token"):
            return refreshed["token"]

    if not status["token"]:
        return ""
    if status["expired"] and not allow_expired:
        logger.warning("Sheypoor session token in %s has expired and could not be refreshed.", status.get("file"))
        return ""
    return status["token"]
