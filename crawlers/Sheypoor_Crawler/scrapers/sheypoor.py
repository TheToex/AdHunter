"""
Sheypoor.com crawler scraper.

این ماژول وظیفه جستجو در وب‌سایت شیپور بر اساس کلیدواژه و شهر،
استخراج آگهی‌ها، استخراج اطلاعات تماس و ذخیره استاندارد داده‌ها را بر عهده دارد.
"""

import re
import json
import logging
import urllib.parse
from typing import Any, Dict, List, Optional
from bs4 import BeautifulSoup
import requests

from .base import BaseScraper, PHONE_REGEX
from models import Listing
from cities import get_city_slug
from config import SHEYPOOR_DEFAULT_CITY_ID

logger = logging.getLogger(__name__)

SHEYPOOR_BASE_URL = "https://www.sheypoor.com"
SHEYPOOR_API_LISTING = "https://www.sheypoor.com/api/v10.0.0/listings/{}"
SHEYPOOR_API_NUMBER = "https://www.sheypoor.com/api/v10.0.0/listings/{}/number"

def normalize_phone(raw_phone: str) -> str:
    """استانداردسازی شماره‌های همراه ایران به فرمت 09xxxxxxxxx"""
    if not raw_phone:
        return "ندارد"
    persian_to_english = str.maketrans('۰۱۲۳۴۵۶۷۸۹', '0123456789')
    phone = str(raw_phone).translate(persian_to_english).strip()
    
    # حذف کاراکترهای غیرعددی به جز +
    digits = re.sub(r'\D', '', phone)
    if digits.startswith("98") and len(digits) == 12:
        digits = "0" + digits[2:]
    elif digits.startswith("9") and len(digits) == 10:
        digits = "0" + digits
        
    if digits.startswith("09") and len(digits) == 11:
        return digits
    return "ندارد"


class SheypoorScraper(BaseScraper):
    name = "sheypoor"

    def __init__(self, city_id: int = SHEYPOOR_DEFAULT_CITY_ID, city_name: str = "تهران"):
        super().__init__()
        self.city_id = city_id
        self.city_name = city_name
        self.city_slug = get_city_slug(city_id, city_name)
        self.token = ""
        self.token_expired = False

    def update_token(self, token_val):
        """به‌روزرسانی توکن احراز هویت شیپور"""
        self.token_expired = False
        if isinstance(token_val, dict):
            self.token = token_val.get("token") or token_val.get("access_token") or ""
        elif isinstance(token_val, str):
            self.token = token_val.strip()

        if self.token:
            if self.token.lower().startswith("bearer "):
                self.token = self.token[7:].strip()
            self.session.headers["Authorization"] = f"Bearer {self.token}"
            self.session.cookies.set("access_token", f"Bearer {self.token}", domain=".sheypoor.com")
            self.session.cookies.set("token", self.token, domain=".sheypoor.com")
            self.session.cookies.set("user_logged_in", "1", domain=".sheypoor.com")
            self.session.cookies.set("user-logged-in", "1", domain=".sheypoor.com")

    def search(self, topic: str, max_pages: int = 1) -> List[Listing]:
        """
        جستجوی کلیدواژه در شیپور با پیمایش صفحات مشخص‌شده
        """
        listings: List[Listing] = []
        seen_ids = set()

        for page in range(1, max_pages + 1):
            logger.info("[%s] Fetching page %d/%d for topic: %s (City: %s)", self.name, page, max_pages, topic, self.city_slug)
            
            encoded_query = urllib.parse.quote(topic)
            if self.city_slug == "iran":
                search_url = f"{SHEYPOOR_BASE_URL}/s/iran?q={encoded_query}&p={page}"
            else:
                search_url = f"{SHEYPOOR_BASE_URL}/s/{self.city_slug}?q={encoded_query}&p={page}"

            try:
                resp = self.get(search_url)
            except Exception as e:
                logger.warning("[%s] Failed to fetch page %d: %s", self.name, page, e)
                break

            page_listings = self._parse_search_page(resp.text)
            if not page_listings:
                # تلاش با پارامتر page_num به عنوان fallback
                if page > 1:
                    fallback_url = f"{search_url}&page_num={page}"
                    try:
                        resp_fallback = self.get(fallback_url)
                        page_listings = self._parse_search_page(resp_fallback.text)
                    except:
                        pass

            new_count = 0
            for item in page_listings:
                if item.post_id and item.post_id not in seen_ids:
                    seen_ids.add(item.post_id)
                    listings.append(item)
                    new_count += 1

            logger.info("[%s] Page %d returned %d new listings (Total so far: %d)", self.name, page, new_count, len(listings))

            if new_count == 0:
                logger.info("[%s] No more listings found on page %d, ending search.", self.name, page)
                break

            if page < max_pages:
                self.sleep_between_requests()

        return listings

    def _parse_search_page(self, html_content: str) -> List[Listing]:
        """پارس کردن کارت‌های آگهی موجود در صفحه جستجو"""
        listings: List[Listing] = []
        soup = BeautifulSoup(html_content, "html.parser")

        # 1. جستجوی کارت‌ها با data-test-id حاوی ad-item-
        ad_elements = soup.find_all("a", attrs={"data-test-id": re.compile(r"^ad-item-")})
        
        # در صورت نبود این اتریبیوت، جستجو با لینک‌های /v/
        if not ad_elements:
            ad_elements = soup.find_all("a", href=re.compile(r"^/v/.*-\d+\.html$"))

        for ad in ad_elements:
            try:
                href = ad.get("href", "")
                if not href:
                    continue

                # استخراج ID
                post_id_match = re.search(r"-(\d+)\.html", href)
                post_id = post_id_match.group(1) if post_id_match else ""
                if not post_id and "data-test-id" in ad.attrs:
                    tid = ad["data-test-id"]
                    post_id = tid.replace("ad-item-", "")

                if not post_id:
                    continue

                full_url = href if href.startswith("http") else f"{SHEYPOOR_BASE_URL}{href}"

                # استخراج عنوان
                title = ""
                h2 = ad.find("h2")
                if h2:
                    title = h2.get_text(strip=True)
                if not title:
                    img = ad.find("img")
                    if img and img.get("alt"):
                        title = img.get("alt", "").strip()

                if not title:
                    title = f"آگهی شیپور {post_id}"

                # استخراج دقیق قیمت
                price = "توافقی"
                # جستجوی المان‌های قیمت (به جز h2 و تگ‌های عنوان که کلاس یکسان دارند)
                price_candidates = ad.find_all(["span", "div", "p"], class_=re.compile(r"text-heading-[345]-bolder"))
                found_price = False
                for pc in price_candidates:
                    if pc.find_parent("h2") or pc.name in ["h1", "h2", "h3", "h4"]:
                        continue
                    txt = pc.get_text(strip=True)
                    if txt and txt != title:
                        cleaned_txt = txt.replace("تومان", "").replace("توافقی", "").replace("رایگان", "").strip()
                        if any(ch.isdigit() or ch in "۰۱۲۳۴۵۶۷۸۹" for ch in cleaned_txt) or not any(ch.isalpha() for ch in cleaned_txt):
                            price = f"{txt} تومان" if "تومان" not in txt else txt
                            found_price = True
                            break

                if not found_price:
                    # جستجوی مقادیر توافقی، رایگان یا عبارات حاوی تومان
                    for elem in ad.find_all(["span", "p", "div"]):
                        if elem.find_parent("h2") or elem.name in ["h1", "h2"]:
                            continue
                        txt = elem.get_text(strip=True)
                        if "توافقی" in txt:
                            price = "توافقی"
                            found_price = True
                            break
                        elif "رایگان" in txt:
                            price = "رایگان"
                            found_price = True
                            break
                        elif "تومان" in txt and len(txt) <= 35:
                            price = txt
                            found_price = True
                            break

                # استخراج موقعیت و شهر
                city_district = self.city_name
                smalls = ad.find_all("small")
                if smalls:
                    city_district = smalls[0].get_text(strip=True)

                # استخراج تصویر
                img_url = ""
                img = ad.find("img")
                if img:
                    img_url = img.get("src") or img.get("data-src") or ""
                    if not img_url and img.get("srcset"):
                        img_url = img["srcset"].split()[0]

                listing = Listing(
                    source="sheypoor",
                    post_id=post_id,
                    title=title,
                    price=price,
                    city=self.city_slug,
                    city_name=city_district or self.city_name,
                    phone="ندارد",
                    url=full_url,
                    image_url=img_url or None,
                    description=None,
                    raw={"ad_id": post_id, "url": full_url}
                )
                listings.append(listing)
            except Exception as ex:
                logger.debug("[%s] Error parsing ad card: %s", self.name, ex)
                continue

        return listings

    def fetch_phone_number(self, listing: Listing) -> str:
        """
        استخراج شماره تماس آگهی با بررسی صفحه جزئیات آگهی،
        متن توضیحات و همچنین API استعلام شماره تماس در شیپور
        """
        post_id = listing.post_id
        if not post_id and listing.url:
            m = re.search(r"-(\d+)\.html", listing.url)
            if m:
                post_id = m.group(1)

        phone_found = "ندارد"

        # 1. دریافت صفحه کامل آگهی
        detail_url = listing.url or f"{SHEYPOOR_BASE_URL}/v/ad-{post_id}.html"
        try:
            resp = self.get(detail_url)
            html_text = resp.text

            persian_to_english = str.maketrans('۰۱۲۳۴۵۶۷۸۹', '0123456789')

            soup = BeautifulSoup(html_text, "html.parser")
            # حذف تگ‌های اسکریپت، استایل و متادیتا برای جلوگیری از مچ شدن هش‌های وب‌پک
            for tag in soup(["script", "style", "noscript", "svg", "header", "footer"]):
                tag.decompose()

            # الف) استخراج توضیحات تکمیلی
            desc_div = soup.find("div", class_=re.compile(r"break-words"))
            if desc_div:
                listing.description = desc_div.get_text(" ", strip=True)
            elif not listing.description:
                meta_desc = soup.find("meta", attrs={"name": "description"})
                if meta_desc and meta_desc.get("content"):
                    listing.description = meta_desc["content"]

            # ب) جستجوی شماره تماس در متن تمیز و توضیحات
            main_elem = soup.find("main") or soup.find("article") or soup.body
            clean_page_text = main_elem.get_text(" ", strip=True) if main_elem else ""
            raw_corpus = f"{listing.title} {listing.description or ''} {clean_page_text}".translate(persian_to_english)
            # استانداردسازی فاصله‌ها و خط تیره بین ارقام (مانند 0912-345-6789)
            simplified_corpus = re.sub(r'(\d)[\s\-_]+(\d)', r'\1\2', raw_corpus)
            simplified_corpus = re.sub(r'(\d)[\s\-_]+(\d)', r'\1\2', simplified_corpus)

            matched = PHONE_REGEX.findall(simplified_corpus)
            for cand in matched:
                norm = normalize_phone(cand)
                if norm != "ندارد":
                    phone_found = norm
                    break

        except Exception as e:
            logger.debug("[%s] Error getting detail page for %s: %s", self.name, post_id, e)

        # 2. در صورت عدم یافتن شماره در توضیحات، استعلام از API اختصاصی شیپور
        if phone_found == "ندارد" and post_id:
            if not self.token or self.token_expired:
                # بدون توکن معتبر یا در صورت انقضا، درخواست مجدد به API منجر به 401 می‌شود
                pass
            else:
                api_num_url = SHEYPOOR_API_NUMBER.format(post_id)
                try:
                    headers = {
                        "Accept": "application/vnd.api+json, application/json",
                        "Authorization": f"Bearer {self.token}"
                    }
                    api_resp = self.session.get(api_num_url, headers=headers, timeout=10)
                    if api_resp.status_code == 200:
                        api_data = api_resp.json()
                        num = None
                        if isinstance(api_data, dict):
                            if "data" in api_data and isinstance(api_data["data"], dict):
                                num = api_data["data"].get("phone") or api_data["data"].get("mobile") or api_data["data"].get("phoneNumber")
                            if not num:
                                num = api_data.get("phone") or api_data.get("mobile") or api_data.get("number")
                        if num:
                            phone_found = normalize_phone(num)
                    elif api_resp.status_code in (401, 403):
                        # Try automatic token refresh
                        try:
                            from auth.get_token import load_token
                            new_token = load_token(force_refresh=True)
                            if new_token and new_token != self.token:
                                self.update_token(new_token)
                                headers["Authorization"] = f"Bearer {self.token}"
                                retry_resp = self.session.get(api_num_url, headers=headers, timeout=10)
                                if retry_resp.status_code == 200:
                                    retry_data = retry_resp.json()
                                    num = None
                                    if isinstance(retry_data, dict):
                                        if "data" in retry_data and isinstance(retry_data["data"], dict):
                                            num = retry_data["data"].get("phone") or retry_data["data"].get("mobile") or retry_data["data"].get("phoneNumber")
                                        if not num:
                                            num = retry_data.get("phone") or retry_data.get("mobile") or retry_data.get("number")
                                    if num:
                                        phone_found = normalize_phone(num)
                        except Exception:
                            pass

                        if phone_found == "ندارد":
                            self.token_expired = True
                            logger.warning(
                                "[%s] Sheypoor session token is expired or unauthorized (401). "
                                "Please renew session in Web Panel Settings. Falling back to description extraction only.",
                                self.name
                            )
                except Exception as err:
                    logger.debug("[%s] Error querying Sheypoor phone API for %s: %s", self.name, post_id, err)

        return phone_found
