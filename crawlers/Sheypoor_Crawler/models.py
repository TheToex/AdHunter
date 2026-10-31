from dataclasses import dataclass, field
from typing import Optional


@dataclass
class Listing:
    """یک آگهی استخراج‌شده از شیپور."""

    source: str = "sheypoor"    # همیشه "sheypoor"
    post_id: str = ""           # شناسه‌ی یکتای آگهی در شیپور
    title: str = ""
    price: Optional[str] = None
    city: Optional[str] = None
    city_name: Optional[str] = None
    phone: str = "ندارد"        # شماره تماس (در صورت پیدا نشدن: "ندارد")
    url: Optional[str] = None
    image_url: Optional[str] = None
    description: Optional[str] = None
    raw: dict = field(default_factory=dict)  # داده‌های تکمیلی برای دیباگ

    def unique_key(self) -> str:
        """کلید یکتا برای جلوگیری از ذخیره‌ی تکراری آگهی‌ها."""
        return f"{self.source}:{self.post_id}"
