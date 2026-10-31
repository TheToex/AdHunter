import re
import time
import logging
from abc import ABC, abstractmethod
from typing import List

import requests
from bs4 import BeautifulSoup

from config import DEFAULT_HEADERS, REQUEST_DELAY_SECONDS, MAX_RETRIES, REQUEST_TIMEOUT
from models import Listing

logger = logging.getLogger(__name__)

# شماره‌ی موبایل ایران یا تلفن ثابت با پیش‌شماره
PHONE_REGEX = re.compile(r"(?:\+?98|0)?9\d{9}|0\d{2,3}-?\d{7,8}")


class BaseScraper(ABC):
    """
    کلاس پایه‌ی کراولر دیوار (شامل session/retry مشترک).
    """

    name: str = "base"

    def __init__(self):
        self.session = requests.Session()
        self.session.headers.update(DEFAULT_HEADERS)


    def _get_dynamic_delay(self):
        if hasattr(self, 'custom_delay') and self.custom_delay is not None:
            try:
                return float(self.custom_delay)
            except (ValueError, TypeError):
                pass
        import json
        import os
        delay = REQUEST_DELAY_SECONDS
        candidates = [
            os.path.join(os.path.dirname(os.path.dirname(__file__)), 'crawler_settings.json'),
            "/sessions/crawlers/divar/crawler_settings.json",
            "/var/www/sessions/crawlers/divar/crawler_settings.json",
        ]
        existing = [p for p in candidates if os.path.exists(p)]
        existing.sort(key=lambda p: os.path.getmtime(p), reverse=True)
        for settings_file in existing:
            try:
                with open(settings_file, 'r', encoding='utf-8') as sf:
                    conf = json.load(sf)
                    if isinstance(conf, dict):
                        for k in ("REQUEST_DELAY_SECONDS", "delay", "request_delay_seconds"):
                            if k in conf and conf[k] is not None:
                                return float(conf[k])
            except:
                pass
        return delay

    def _request(self, method: str, url: str, **kwargs) -> requests.Response:
        """درخواست HTTP با retry و backoff ساده."""
        last_exc = None
        for attempt in range(1, MAX_RETRIES + 1):
            try:
                resp = self.session.request(
                    method, url, timeout=REQUEST_TIMEOUT, **kwargs
                )
                resp.raise_for_status()
                return resp
            except requests.RequestException as exc:
                last_exc = exc
                logger.warning(
                    "[%s] خطا در تلاش %d/%d برای %s: %s",
                    self.name, attempt, MAX_RETRIES, url, exc,
                )
                time.sleep(self._get_dynamic_delay() * attempt)  # backoff افزایشی
        raise last_exc

    def get(self, url: str, **kwargs) -> requests.Response:
        return self._request("GET", url, **kwargs)

    def post(self, url: str, **kwargs) -> requests.Response:
        return self._request("POST", url, **kwargs)

    def sleep_between_requests(self):
        time.sleep(self._get_dynamic_delay())

    def fetch_phone_number(self, url: str) -> str:
        """
        Attempts to fetch a phone number from a listing detail page.

        Note: Divar often hides phone numbers behind a login-protected action,
        so an empty result does not necessarily mean the listing has no phone.
        """
        if not url:
            return ""

        try:
            resp = self.get(url)
        except Exception as exc:
            logger.warning(
                "[%s] Failed to fetch listing details (%s): %s",
                self.name,
                url,
                exc,
            )
            return ""

        soup = BeautifulSoup(resp.text, "html.parser")
        text = soup.get_text(" ")
        match = PHONE_REGEX.search(text)

        return match.group(0) if match else ""

    @abstractmethod
    def search(self, topic: str, max_pages: int) -> List[Listing]:
        """جستجوی موضوع مورد نظر و برگرداندن لیست آگهی‌ها."""
        raise NotImplementedError
