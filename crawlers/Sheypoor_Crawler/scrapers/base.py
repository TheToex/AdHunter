import re
import time
import logging
from abc import ABC, abstractmethod
from typing import List

import requests
from config import DEFAULT_HEADERS, REQUEST_DELAY_SECONDS, MAX_RETRIES, REQUEST_TIMEOUT
from models import Listing

logger = logging.getLogger(__name__)

# الگوی شماره موبایل ایران (با ۰۹ یا بدون صفر یا با پیش‌شماره ۹۸)
PHONE_REGEX = re.compile(r"(?:\+?98|0)?9\d{9}")

class BaseScraper(ABC):
    """کلاس پایه‌ی کراولر شیپور."""

    name: str = "sheypoor_base"

    def __init__(self):
        self.session = requests.Session()
        self.session.headers.update(DEFAULT_HEADERS)

    def _get_dynamic_delay(self) -> float:
        import json
        import os
        delay = REQUEST_DELAY_SECONDS
        settings_file = os.path.join(os.path.dirname(os.path.dirname(__file__)), 'crawler_settings.json')
        if os.path.exists(settings_file):
            try:
                with open(settings_file, 'r', encoding='utf-8') as sf:
                    conf = json.load(sf)
                    if "REQUEST_DELAY_SECONDS" in conf:
                        delay = float(conf["REQUEST_DELAY_SECONDS"])
            except Exception:
                pass
        return delay

    def _request(self, method: str, url: str, **kwargs) -> requests.Response:
        """درخواست HTTP با retry و backoff."""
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
                time.sleep(self._get_dynamic_delay() * attempt)
        raise last_exc

    def get(self, url: str, **kwargs) -> requests.Response:
        return self._request("GET", url, **kwargs)

    def post(self, url: str, **kwargs) -> requests.Response:
        return self._request("POST", url, **kwargs)

    def sleep_between_requests(self):
        time.sleep(self._get_dynamic_delay())

    @abstractmethod
    def search(self, topic: str, max_pages: int) -> List[Listing]:
        """جستجوی موضوع مورد نظر و برگرداندن لیست آگهی‌ها."""
        raise NotImplementedError
