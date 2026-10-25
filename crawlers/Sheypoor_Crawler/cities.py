"""
نگاشت شناسه‌ها و نام‌های شهرهای ایران به اسلاگ‌های استاندارد در وب‌سایت شیپور (Sheypoor).
"""

CITY_ID_MAP = {
    0: "iran",           # کل ایران
    1: "tehran",         # تهران
    2: "mashhad",        # مشهد
    3: "karaj",          # کرج
    4: "shiraz",         # شیراز
    5: "isfahan",        # اصفهان
    6: "ahvaz",          # اهواز
    7: "tabriz",         # تبریز
    8: "kermanshah",     # کرمانشاه
    9: "qom",            # قم
    10: "rasht",         # رشت
    11: "urmia",         # ارومیه
    12: "zahedan",       # زاهدان
    13: "hamedan",       # همدان
    14: "kerman",        # کرمان
    15: "yazd",          # یزد
    16: "ardabil",       # اردبیل
    17: "bandar-abbas",   # بندرعباس
    18: "arak",          # اراک
    19: "eslamshahr",    # اسلام‌شهر
    20: "zanjan",        # زنجان
    21: "sanandaj",      # سنندج
    22: "qazvin",        # قزوین
    23: "khorramabad",   # خرم‌آباد
    24: "gorgan",        # گرگان
    25: "sari",          # ساری
    26: "shahriar",      # شهریار
    27: "shahr-e-qods",  # قدس
    28: "kashan",        # کاشان
    29: "malard",        # ملارد
    30: "dezful",        # دزفول
}

CITY_NAME_MAP = {
    "کل ایران": "iran",
    "ایران": "iran",
    "تهران": "tehran",
    "مشهد": "mashhad",
    "کرج": "karaj",
    "شیراز": "shiraz",
    "اصفهان": "isfahan",
    "اهواز": "ahvaz",
    "تبریز": "tabriz",
    "کرمانشاه": "kermanshah",
    "قم": "qom",
    "رشت": "rasht",
    "ارومیه": "urmia",
    "زاهدان": "zahedan",
    "همدان": "hamedan",
    "کرمان": "kerman",
    "یزد": "yazd",
    "اردبیل": "ardabil",
    "بندرعباس": "bandar-abbas",
    "اراک": "arak",
    "اسلام‌شهر": "eslamshahr",
    "اسلامشهر": "eslamshahr",
    "زنجان": "zanjan",
    "سنندج": "sanandaj",
    "قزوین": "qazvin",
    "خرم‌آباد": "khorramabad",
    "خرم اباد": "khorramabad",
    "گرگان": "gorgan",
    "ساری": "sari",
    "شهریار": "shahriar",
    "قدس": "shahr-e-qods",
    "شهر قدس": "shahr-e-qods",
    "کاشان": "kashan",
    "ملارد": "malard",
    "دزفول": "dezful",
}

def get_city_slug(city_id: int = 1, city_name: str = "تهران") -> str:
    """دریافت اسلاگ انگلیسی شهر بر اساس شناسه یا نام شهر"""
    if city_name:
        clean_name = city_name.strip()
        if clean_name in CITY_NAME_MAP:
            return CITY_NAME_MAP[clean_name]
        for name, slug in CITY_NAME_MAP.items():
            if name in clean_name or clean_name in name:
                return slug

    if city_id in CITY_ID_MAP:
        return CITY_ID_MAP[city_id]

    return "tehran"
