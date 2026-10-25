import os
import json
import logging

logger = logging.getLogger(__name__)

# مسیرهای محتمل برای کوکی‌ها و توکن شیپور
TOKEN_FILE_CANDIDATES = [
    "/sessions/crawlers/sheypoor/sheypoor_cookies.json",
    "/var/www/sessions/crawlers/sheypoor/sheypoor_cookies.json",
    os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "sessions", "crawlers", "sheypoor", "sheypoor_cookies.json"),
    os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "sheypoor_cookies.json"),
]

def load_token() -> str:
    """بارگزاری توکن شیپور از فایل‌های سشن ذخیره شده"""
    for file_path in TOKEN_FILE_CANDIDATES:
        if os.path.exists(file_path):
            try:
                with open(file_path, "r", encoding="utf-8") as f:
                    data = json.load(f)
                    token = ""
                    if isinstance(data, dict):
                        token = data.get("token") or data.get("access_token") or ""
                    elif isinstance(data, str):
                        token = data.strip()
                    if token:
                        if token.lower().startswith("bearer "):
                            token = token[7:].strip()
                        return token
            except Exception as e:
                logger.warning("Error reading token file %s: %s", file_path, e)
    return ""
