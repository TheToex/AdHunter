import os
import json

SETTINGS_FILE = os.path.join(os.path.dirname(__file__), 'crawler_settings.json')
SETTINGS_FILE_CANDIDATES = [
    SETTINGS_FILE,
    "/sessions/crawlers/sheypoor/crawler_settings.json",
    "/sessions/crawlers/sheypoor/settings.json",
    "/var/www/sessions/crawlers/sheypoor/crawler_settings.json",
    "/var/www/sessions/crawlers/sheypoor/settings.json",
    os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "sessions", "crawlers", "sheypoor", "crawler_settings.json"),
    os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "sessions", "crawlers", "sheypoor", "settings.json"),
]

def load_custom_settings():
    settings = {}
    existing_files = [p for p in SETTINGS_FILE_CANDIDATES if os.path.exists(p)]
    existing_files.sort(key=lambda p: os.path.getmtime(p), reverse=True)
    for sf_path in existing_files:
        try:
            with open(sf_path, 'r', encoding='utf-8') as f:
                data = json.load(f)
                if isinstance(data, dict):
                    settings.update(data)
                    break
        except Exception:
            pass
    return settings

custom_settings = load_custom_settings()

def get_setting(key, default, cast_type=str):
    latest = load_custom_settings()
    val = None
    if key in latest and latest[key] is not None:
        val = latest[key]
    elif key.lower() in latest and latest[key.lower()] is not None:
        val = latest[key.lower()]
    elif key == "REQUEST_DELAY_SECONDS" and "delay" in latest and latest["delay"] is not None:
        val = latest["delay"]
    elif key in custom_settings and custom_settings[key] is not None:
        val = custom_settings[key]
    elif key.lower() in custom_settings and custom_settings[key.lower()] is not None:
        val = custom_settings[key.lower()]
    elif key == "REQUEST_DELAY_SECONDS" and "delay" in custom_settings and custom_settings["delay"] is not None:
        val = custom_settings["delay"]
    else:
        val = os.getenv(key, default)

    try:
        return cast_type(val)
    except Exception:
        return cast_type(default)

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
