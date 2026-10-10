"""
Divar.ir crawler.

Uses the internal post-list search endpoint and continues pagination by
sending the pagination token returned by the previous response.
"""

import copy
import logging
import requests
from typing import Any, Dict, List, Optional

from .base import BaseScraper, PHONE_REGEX
from models import Listing
from config import DIVAR_DEFAULT_CITY_ID

logger = logging.getLogger(__name__)

SEARCH_URL = "https://api.divar.ir/v8/postlist/w/search"
CONTACT_URL = "https://api.divar.ir/v8/postcontact/web/contact_info_v2/{}"

class DivarScraper(BaseScraper):
    name = "divar"

    def __init__(self, city_id: int = DIVAR_DEFAULT_CITY_ID):
        super().__init__()
        self.city_id = city_id

    def update_token(self, cookies_dict: dict):
        """به‌روزرسانی نشست با تزریق تمام کوکی‌های مرورگر"""
        if not isinstance(cookies_dict, dict):
            logger.warning("[divar] Invalid cookies format received.")
            return
            
        # پاک کردن کوکی‌های قبلی و قرار دادن تمام کوکی‌های جدید در نشست
        self.session.cookies.clear()
        self.session.cookies.update(cookies_dict)

    def fetch_phone_number(self, post_token: str) -> str:
        """گرفتن شماره با متد POST و هندل کردن اعداد فارسی"""
        url = CONTACT_URL.format(post_token)
        try:
            # ارسال درخواست POST
            resp = self.post(url, json={})
            
            # تبدیل اعداد فارسی به انگلیسی
            persian_to_english = str.maketrans('۰۱۲۳۴۵۶۷۸۹', '0123456789')
            english_text = resp.text.translate(persian_to_english)
            
            match = PHONE_REGEX.search(english_text)
            if match:
                return match.group(0)
            return "Hidden/None"
            
        except requests.exceptions.HTTPError as exc:
            # اگر خطای ۴۰۱ یا ۴۰۳ گرفتیم، یعنی توکن نداریم یا باطل شده است
            if exc.response is not None and exc.response.status_code in (401, 403):
                return "EXPIRED"
                
            logger.warning("[%s] HTTP Error for %s: %s", self.name, post_token, exc)
            return "Error"
            
        except Exception as exc:
            logger.warning("[%s] Error fetching phone for %s: %s", self.name, post_token, exc)
            return "Error"

    def _build_payload(self, topic: str) -> Dict[str, Any]:
        payload = {
            "disable_recommendation": False,
            "map_state": {
                "camera_info": {},
                "bbox": {},
            },
            "page_state": "DEFAULT",
            "previous_place_ids": [],
            "search_data": {
                "query": topic,
                "form_data": {
                    "data": {
                        "category": {
                            "str": {"value": "ROOT"}
                        }
                    }
                },
            },
            "source_view": "SEARCH",
        }
        
        if self.city_id != 0:
            payload["city_ids"] = [str(self.city_id)]
            
        return payload

    def _parse_widget(self, widget: dict) -> Optional[Listing]:
        try:
            if widget.get("widget_type") != "POST_ROW":
                return None

            data = widget.get("data", {})
            token = data.get("token")
            title = data.get("title")

            if not token or not title:
                return None

            return Listing(
                source=self.name,
                post_id=token,
                title=title,
                price=data.get("middle_description_text"),
                city=data.get("bottom_description_text"),
                city_name=getattr(self, "city_name", "تهران"),
                url=f"https://divar.ir/v/{token}",
                image_url=data.get("image_url"),
                description=data.get("top_description_text"),
                raw=widget,
            )

        except Exception as exc:
            logger.warning("[divar] Failed to parse widget: %s", exc)
            return None

    def _extract_pagination_data(self, body: Dict[str, Any]) -> Optional[Dict[str, Any]]:
        pagination_data = body.get("pagination_data")

        if isinstance(pagination_data, dict):
            return pagination_data

        pagination = body.get("pagination")
        if isinstance(pagination, dict):
            nested_data = pagination.get("data")
            if isinstance(nested_data, dict):
                return nested_data

        return None

    def _has_next_page(self, body: Dict[str, Any]) -> bool:
        pagination = body.get("pagination")

        if isinstance(pagination, dict) and "has_next_page" in pagination:
            return bool(pagination["has_next_page"])

        if "has_next_page" in body:
            return bool(body["has_next_page"])

        return True

    def search(self, topic: str, max_pages: int) -> List[Listing]:
        results: List[Listing] = []

        if max_pages <= 0:
            logger.warning("[divar] max_pages must be greater than zero.")
            return results

        payload = self._build_payload(topic)
        seen_post_ids = set()
        seen_pagination_tokens = set()

        for page_number in range(1, max_pages + 1):
            try:
                logger.info("[divar] Fetching page %d/%d...", page_number, max_pages)
                resp = self.post(SEARCH_URL, json=payload)
                body = resp.json()

            except ValueError as exc:
                logger.error("[divar] Invalid JSON response on page %d: %s", page_number, exc)
                break
            except Exception as exc:
                logger.error("[divar] Request failed on page %d: %s", page_number, exc)
                break

            widgets = body.get("list_widgets") or []
            page_listings_count = 0

            for widget in widgets:
                listing = self._parse_widget(widget)

                if not listing:
                    continue

                if listing.post_id in seen_post_ids:
                    continue

                seen_post_ids.add(listing.post_id)
                results.append(listing)
                page_listings_count += 1

            logger.info("[divar] Page %d collected %d new listings. Total: %d", page_number, page_listings_count, len(results))

            if not widgets:
                logger.info("[divar] No widgets returned. Pagination stopped.")
                break

            if not self._has_next_page(body):
                logger.info("[divar] No next page available. Pagination stopped.")
                break

            pagination_data = self._extract_pagination_data(body)

            if not pagination_data:
                logger.info("[divar] No pagination_data returned. Pagination stopped.")
                break

            pagination_signature = repr(pagination_data)
            if pagination_signature in seen_pagination_tokens:
                logger.warning("[divar] Repeated pagination token detected. Pagination stopped.")
                break

            seen_pagination_tokens.add(pagination_signature)

            payload = copy.deepcopy(payload)
            payload["pagination_data"] = pagination_data

            if page_number < max_pages:
                self.sleep_between_requests()

        logger.info("[divar] Crawl completed. Total unique listings: %d", len(results))
        return results