import os
import json
import base64
import time
import logging

logger = logging.getLogger(__name__)

# مسیرهای محتمل برای کوکی‌ها و توکن شیپور
TOKEN_FILE_CANDIDATES = [
    "/sessions/crawlers/sheypoor/sheypoor_cookies.json",
    "/var/www/sessions/crawlers/sheypoor/sheypoor_cookies.json",
    os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "sessions", "crawlers", "sheypoor", "sheypoor_cookies.json"),
    os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "sheypoor_cookies.json"),
]

def is_jwt_expired(token: str) -> bool:
    """بررسی منقضی بودن توکن JWT شیپور بر اساس فیلد exp"""
    try:
        parts = token.split(".")
        if len(parts) == 3:
            payload_b64 = parts[1]
            payload_b64 += "=" * ((4 - len(payload_b64) % 4) % 4)
            payload_json = base64.b64decode(payload_b64).decode("utf-8")
            payload = json.loads(payload_json)
            exp = payload.get("exp")
            if exp and time.time() >= exp:
                return True
    except Exception:
        pass
    return False

def get_token_status() -> dict:
    """دریافت وضعیت کامل توکن (وجود، انقضا و شماره ثبت‌شده)"""
    for file_path in TOKEN_FILE_CANDIDATES:
        if os.path.exists(file_path):
            try:
                with open(file_path, "r", encoding="utf-8") as f:
                    data = json.load(f)
                    token = ""
                    phone = ""
                    if isinstance(data, dict):
                        token = data.get("token") or data.get("access_token") or ""
                        phone = data.get("phone", "")
                    elif isinstance(data, str):
                        token = data.strip()

                    if token:
                        if token.lower().startswith("bearer "):
                            token = token[7:].strip()
                        expired = is_jwt_expired(token)
                        return {
                            "token": token,
                            "phone": phone,
                            "expired": expired,
                            "valid": not expired,
                            "file": file_path
                        }
            except Exception as e:
                logger.warning("Error reading token file %s: %s", file_path, e)
    return {"token": "", "phone": "", "expired": False, "valid": False, "file": None}

def load_token(allow_expired: bool = False) -> str:
    """بارگزاری توکن شیپور از فایل‌های سشن ذخیره شده"""
    status = get_token_status()
    if not status["token"]:
        return ""
    if status["expired"] and not allow_expired:
        logger.warning("Sheypoor session token in %s has expired.", status.get("file"))
        return ""
    return status["token"]

