import re
from typing import Any, Optional, Tuple, List

PERSIAN_ARABIC_DIGITS = {
    '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4',
    '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9',
    '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4',
    '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9',
}

INVALID_KEYWORDS = {
    "hidden", "hidden/none", "none", "null", "undefined",
    "ندارد", "error", "false", "nan", "n/a", "no", "پنهان", "ناشناس", "expired"
}

def clean_phone_string(raw: Any) -> str:
    """Converts input to string, strips whitespace, converts Persian & Arabic digits to ASCII."""
    if raw is None:
        return ""
    s = str(raw).strip()
    for fa_ar, en in PERSIAN_ARABIC_DIGITS.items():
        s = s.replace(fa_ar, en)
    return s

def is_invalid_phone_text(s: str) -> bool:
    """Checks if text contains indicators of hidden, missing or masked phone number."""
    if not s:
        return True
    lower = s.lower()
    if lower in INVALID_KEYWORDS:
        return True
    for kw in ["hidden", "none", "xxx", "***", "پنهان", "ندارد", "error", "expired"]:
        if kw in lower:
            return True
    return False

def normalize_iranian_mobile(raw_phone: Any) -> Optional[str]:
    """
    Validates and normalizes an Iranian mobile phone number to domestic format: 09xxxxxxxxx (11 digits).
    Returns None if the number is invalid, hidden, a landline, or malformed.
    """
    if raw_phone is None:
        return None
        
    cleaned = clean_phone_string(raw_phone)
    if is_invalid_phone_text(cleaned):
        return None

    # Keep only digits
    digits = re.sub(r'[^0-9]', '', cleaned)
    if not digits:
        return None

    res = None
    # 1) International format with 00: 00989xxxxxxxxx (14 digits)
    if digits.startswith("00989") and len(digits) == 14:
        res = "0" + digits[4:]

    # 2) International format with 98: 989xxxxxxxxx (12 digits)
    elif digits.startswith("989") and len(digits) == 12:
        res = "0" + digits[2:]

    # 3) Domestic format: 09xxxxxxxxx (11 digits)
    elif digits.startswith("09") and len(digits) == 11:
        res = digits

    # 4) Without leading zero: 9xxxxxxxxx (10 digits)
    elif digits.startswith("9") and len(digits) == 10:
        res = "0" + digits

    # Strictly guarantee it is exactly an 11-digit Iranian mobile number: 09xxxxxxxxx
    if res and re.fullmatch(r'09\d{9}', res):
        return res

    return None

def format_phone_for_platform(mobile_09: str, platform: str) -> str:
    """
    Converts a validated 09xxxxxxxxx number into the platform-specific format:
    - bale: +989xxxxxxxxx
    - rubika: +989xxxxxxxxx
    - whatsapp: 989xxxxxxxxx
    """
    normalized = normalize_iranian_mobile(mobile_09)
    if not normalized:
        raise ValueError(f"Invalid Iranian mobile format: {mobile_09}")

    clean_98 = "98" + normalized[1:]
    plat = platform.lower()
    if plat == 'whatsapp':
        return clean_98
    elif plat in ('bale', 'rubika'):
        return "+" + clean_98
    else:
        return "+" + clean_98

def filter_and_deduplicate_phones(phones: List[Any]) -> Tuple[List[str], int]:
    """
    Filters a list of phone numbers, discarding invalid, hidden, and duplicate entries.
    Returns: (list_of_unique_valid_09_numbers, count_of_filtered_out_items)
    """
    valid_numbers = []
    seen = set()
    total = len(phones) if phones else 0
    
    if phones:
        for p in phones:
            norm = normalize_iranian_mobile(p)
            if norm and norm not in seen:
                seen.add(norm)
                valid_numbers.append(norm)
                
    filtered_count = total - len(valid_numbers)
    return valid_numbers, filtered_count
