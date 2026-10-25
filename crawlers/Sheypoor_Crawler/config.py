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

DEFAULT_HEADERS = {
    "User-Agent": (
        "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 "
        "(KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36"
    ),
    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
    "Accept-Language": "fa-IR,fa;q=0.9,en-US;q=0.8",
}

REQUEST_DELAY_SECONDS = get_setting("REQUEST_DELAY_SECONDS", 1.5, float)
MAX_RETRIES = get_setting("MAX_RETRIES", 3, int)
REQUEST_TIMEOUT = get_setting("REQUEST_TIMEOUT", 15, int)
OUTPUT_DIR = get_setting("OUTPUT_DIR", "output")
MAX_PAGES_PER_SITE = get_setting("MAX_PAGES", 5, int)
SHEYPOOR_DEFAULT_CITY_ID = get_setting("SHEYPOOR_DEFAULT_CITY_ID", 1, int)
