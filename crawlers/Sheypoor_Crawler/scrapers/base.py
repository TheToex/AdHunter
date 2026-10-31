import re
import time
import logging
from abc import ABC, abstractmethod
from typing import List

import requests
from config import DEFAULT_HEADERS, REQUEST_DELAY_SECONDS, MAX_RETRIES, REQUEST_TIMEOUT
from models import Listing

logger = logging.getLogger(__name__)

# الگوی شماره موبایل ایران (با ۰۹ یا بدون صفر یا با پیش‌شماره ۹۸) همراه با بررسی مرز ارقام
PHONE_REGEX = re.compile(r"(?<!\d)(?:(?:\+?98|0)?9\d{9})(?!\d)")

class BaseScraper(ABC):
    """کلاس پایه‌ی کراولر شیپور."""

    name: str = "sheypoor_base"

    def __init__(self):
        self.session = requests.Session()
        self.session.headers.update(DEFAULT_HEADERS)

    def _get_dynamic_delay(self) -> float:
        if hasattr(self, 'custom_delay') and self.custom_delay is not None:
            try:
                return float(self.custom_delay)
            except (ValueError, TypeError):
                pass

        import json
        import os
        from config import REQUEST_DELAY_SECONDS, SETTINGS_FILE_CANDIDATES
        existing_files = [p for p in SETTINGS_FILE_CANDIDATES if os.path.exists(p)]
        existing_files.sort(key=lambda p: os.path.getmtime(p), reverse=True)
        for sf_path in existing_files:
            try:
                with open(sf_path, 'r', encoding='utf-8') as sf:
                    conf = json.load(sf)
                    if isinstance(conf, dict):
                        for k in ("REQUEST_DELAY_SECONDS", "delay", "request_delay_seconds"):
                            if k in conf and conf[k] is not None:
                                return float(conf[k])
            except Exception:
                pass
        return float(REQUEST_DELAY_SECONDS)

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
