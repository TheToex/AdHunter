"""
تنظیمات کلی پروژه.
مقادیر حساس یا قابل‌تغییر رو می‌تونی از طریق فایل .env هم اورراید کنی.
"""

import os
import json

SETTINGS_FILE = os.path.join(os.path.dirname(__file__), 'crawler_settings.json')
custom_settings = {}
if os.path.exists(SETTINGS_FILE):
    try:
        with open(SETTINGS_FILE, 'r', encoding='utf-8') as f:
            custom_settings = json.load(f)
    except Exception:
        pass

def get_setting(key, default, cast_type=str):
    if key in custom_settings:
        return cast_type(custom_settings[key])
    return cast_type(os.getenv(key, default))


# هدر یکسان برای همه‌ی درخواست‌ها؛ برخی سایت‌ها بدون User-Agent معتبر ریکوئست رو رد می‌کنن
DEFAULT_HEADERS = {
    "User-Agent": (
        "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 "
        "(KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36"
    ),
    "Accept-Language": "fa-IR,fa;q=0.9,en-US;q=0.8",
}

# فاصله‌ی زمانی بین هر ریکوئست (ثانیه) — برای جلوگیری از بلاک شدن IP
REQUEST_DELAY_SECONDS = get_setting("REQUEST_DELAY_SECONDS", 1.5, float)

# تعداد تلاش مجدد در صورت خطا
MAX_RETRIES = get_setting("MAX_RETRIES", 3, int)

# تایم‌اوت هر ریکوئست
REQUEST_TIMEOUT = get_setting("REQUEST_TIMEOUT", 15, int)

# مسیر خروجی نتایج
OUTPUT_DIR = get_setting("OUTPUT_DIR", "output")

# حداکثر تعداد صفحه‌ای که کراولر می‌گیره (برای جلوگیری از کراول بی‌نهایت)
MAX_PAGES_PER_SITE = get_setting("MAX_PAGES", 5, int)

# کد شهر پیش‌فرض در دیوار (۱ = تهران). لیست کامل کدها رو باید جداگانه دربیاری.
DIVAR_DEFAULT_CITY_ID = get_setting("DIVAR_DEFAULT_CITY_ID", 1, int)
