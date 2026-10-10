import os
import json

COOKIE_FILE = os.path.join(os.path.dirname(os.path.dirname(__file__)), "divar_cookies.json")

def load_token():
    """Reads the cookie file if it exists."""
    if os.path.exists(COOKIE_FILE):
        with open(COOKIE_FILE, "r", encoding="utf-8") as f:
            return json.load(f)
    return None
