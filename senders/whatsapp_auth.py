import os
import shutil
import asyncio
import time
import re
import sqlite3
from fastapi import HTTPException
from pydantic import BaseModel
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.common.keys import Keys

from whatsapp_driver_manager import get_shared_whatsapp_driver, close_shared_whatsapp_driver, is_whatsapp_logged_in, _wa_driver

class WhatsappRequestCode(BaseModel):
    phone: str

def check_for_whatsapp_errors(driver):
    error_patterns = [
        ("Too many attempts", "واتساپ به دلیل تلاش‌های مکرر این شماره را موقتاً محدود کرده است (Too many attempts). لطفاً ۱۵ الی ۳۰ دقیقه بعد تلاش کنید."),
        ("try again later", "واتساپ به دلیل تلاش‌های مکرر این شماره را موقتاً محدود کرده است. لطفاً ۱۵ الی ۳۰ دقیقه بعد تلاش کنید."),
        ("Number is not valid", "شماره موبایل وارد شده در واتساپ معتبر نیست. لطفاً شماره را بررسی کنید."),
        ("Invalid phone number", "شماره موبایل وارد شده در واتساپ معتبر نیست. لطفاً شماره را بررسی کنید."),
        ("Check your phone", None),
    ]
    for pattern, msg in error_patterns:
        if msg is None:
            continue
        try:
            els = driver.find_elements(By.XPATH, f'//*[contains(text(), "{pattern}")]')
            if any(e.is_displayed() for e in els):
                return msg
        except Exception:
            pass
    return None

def _sync_reset_whatsapp():
    try:
        from whatsapp_driver_manager import _wa_driver
        if _wa_driver is not None:
            edit_links = _wa_driver.find_elements(By.XPATH, '//*[text()="(edit)" or contains(text(), "edit") or contains(text(), "ویرایش")]')
            for el in edit_links:
                try:
                    if el.is_displayed():
                        el.click()
                        return {"status": "success"}
                except Exception:
                    pass
            qr_links = _wa_driver.find_elements(By.XPATH, '//*[contains(text(), "QR")]')
            for el in qr_links:
                try:
                    if el.is_displayed():
                        el.click()
                        return {"status": "success"}
                except Exception:
                    pass
            _wa_driver.get("https://web.whatsapp.com/")
    except Exception:
        pass
    return {"status": "success"}

async def reset_whatsapp():
    return await asyncio.to_thread(_sync_reset_whatsapp)

def _sync_request_code(phone: str):
    driver = None
    try:
        driver = get_shared_whatsapp_driver(headless=True)
        driver.set_page_load_timeout(30)

        # Check if already logged in
        if is_whatsapp_logged_in(driver):
            return {"status": "error", "message": "شما از قبل وارد شده‌اید."}

        # Dismiss any leftover modal or alert
        try:
            ok_btns = driver.find_elements(By.XPATH, "//button[contains(text(), 'OK') or contains(text(), 'ok') or contains(text(), 'تایید')]")
            for b in ok_btns:
                if b.is_displayed():
                    b.click()
                    time.sleep(0.3)
        except Exception:
            pass

        # If already on the pairing code / "Enter code on phone" screen, click (edit) or QR link to go back
        edit_links = driver.find_elements(By.XPATH, '//*[text()="(edit)" or contains(text(), "edit") or contains(text(), "ویرایش")]')
        if edit_links and any(e.is_displayed() for e in edit_links):
            for el in edit_links:
                try:
                    if el.is_displayed():
                        el.click()
                        time.sleep(0.4)
                        break
                except Exception:
                    pass

        # If not on whatsapp web, navigate there
        if "web.whatsapp.com" not in driver.current_url:
            try:
                driver.get("https://web.whatsapp.com/")
            except Exception:
                pass

        # Check for immediate rate-limit modal
        err = check_for_whatsapp_errors(driver)
        if err:
            return {"status": "error", "message": err}

        # Step 1: Wait for either "Link with phone number" or direct phone input
        start_t = time.time()
        input_found = False
        while time.time() - start_t < 15:
            inputs = driver.find_elements(By.XPATH, "//input")
            if inputs and any(i.is_displayed() for i in inputs):
                input_found = True
                break

            # If rate-limit modal popped up, catch it
            err = check_for_whatsapp_errors(driver)
            if err:
                return {"status": "error", "message": err}

            # Check if edit link is visible
            edit_links = driver.find_elements(By.XPATH, '//*[text()="(edit)" or contains(text(), "edit") or contains(text(), "ویرایش")]')
            for el in edit_links:
                try:
                    if el.is_displayed():
                        el.click()
                        time.sleep(0.4)
                        break
                except Exception:
                    pass

            link_btns = driver.find_elements(By.XPATH, '//*[contains(text(), "Log in with phone number") or contains(text(), "Link with phone number") or contains(text(), "شماره")]')
            for el in link_btns:
                try:
                    if el.is_displayed():
                        el.click()
                        try:
                            el.find_element(By.XPATH, "..").click()
                        except Exception:
                            pass
                except Exception:
                    pass

            time.sleep(0.3)

        # Step 2: Ensure input field is ready
        if not input_found:
            # If still not found, try reloading web.whatsapp.com once
            try:
                driver.get("https://web.whatsapp.com/")
                time.sleep(2)
                link_btns = driver.find_elements(By.XPATH, '//*[contains(text(), "Log in with phone number") or contains(text(), "Link with phone number") or contains(text(), "شماره")]')
                for el in link_btns:
                    if el.is_displayed():
                        el.click()
                        time.sleep(0.5)
                        break
            except Exception:
                pass

            try:
                inp_el = WebDriverWait(driver, 8).until(
                    lambda d: [i for i in d.find_elements(By.XPATH, "//input") if i.is_displayed()]
                )
            except Exception:
                err = check_for_whatsapp_errors(driver)
                if err:
                    return {"status": "error", "message": err}
                driver.save_screenshot("/app/wa_fail_transition.png")
                return {"status": "error", "message": "دکمه اتصال با شماره یافت نشد یا صفحه تغییر نکرد. لطفاً دوباره تلاش کنید."}

        inputs = [i for i in driver.find_elements(By.XPATH, "//input") if i.is_displayed()]
        if not inputs:
            return {"status": "error", "message": "فیلد ورود شماره موبایل در صفحه یافت نشد."}

        input_field = inputs[0]
        input_field.click()
        time.sleep(0.1)
        driver.execute_script("arguments[0].value = ''; arguments[0].dispatchEvent(new Event('input', {bubbles: true}));", input_field)
        input_field.send_keys(Keys.CONTROL, "a")
        input_field.send_keys(Keys.BACKSPACE)

        # Format phone number
        raw_digits = re.sub(r'\D', '', str(phone).strip())
        if raw_digits.startswith("09") and len(raw_digits) == 11:
            number = raw_digits[1:]
            country = "98"
        elif raw_digits.startswith("98") and len(raw_digits) >= 12:
            number = raw_digits[2:]
            country = "98"
        elif raw_digits.startswith("9") and len(raw_digits) == 10:
            number = raw_digits
            country = "98"
        else:
            number = raw_digits
            country = "98"

        full_number = f"+{country}{number}"
        input_field.send_keys(full_number)
        time.sleep(0.4)

        # Check for error before next
        err = check_for_whatsapp_errors(driver)
        if err:
            return {"status": "error", "message": err}

        # Step 3: Click Next
        clicked_next = False
        start_next = time.time()
        while time.time() - start_next < 8:
            err = check_for_whatsapp_errors(driver)
            if err:
                return {"status": "error", "message": err}

            next_btns = driver.find_elements(By.XPATH, '//*[contains(text(), "Next") or contains(text(), "بعدی")]')
            for el in next_btns:
                try:
                    if el.is_displayed():
                        el.click()
                        try:
                            el.find_element(By.XPATH, "..").click()
                        except Exception:
                            pass
                        clicked_next = True
                        break
                except Exception:
                    pass
            if clicked_next:
                break
            time.sleep(0.3)

        if not clicked_next:
            err = check_for_whatsapp_errors(driver)
            if err:
                return {"status": "error", "message": err}
            driver.save_screenshot("/app/wa_fail_next.png")
            return {"status": "error", "message": "دکمه بعدی در صفحه یافت نشد."}

        # Step 4: Extract pairing code
        code = ""
        start_code = time.time()
        while time.time() - start_code < 25:
            err = check_for_whatsapp_errors(driver)
            if err:
                return {"status": "error", "message": err}

            # Strategy 1: Spans with 1 character
            spans = driver.find_elements(By.XPATH, '//div[@data-testid="link-device-phone-number-code-screen-instructions"]//span | //div[contains(@aria-details, "instructions")]//span | //div[@dir="ltr"]//span | //div[@aria-live="polite"]//span')
            raw_str = "".join([s.text for s in spans if s.text.strip() != "" and len(s.text.strip()) == 1])
            code_str = re.sub(r'[^A-Za-z0-9]', '', raw_str).upper()
            if len(code_str) >= 8:
                code = code_str[:8]
                break

            # Strategy 2: Code element with dash
            code_boxes = driver.find_elements(By.XPATH, '//*[contains(text(), "-") and string-length(normalize-space(text())) >= 8 and string-length(normalize-space(text())) <= 12]')
            for b in code_boxes:
                c = re.sub(r'[^A-Za-z0-9]', '', b.text).upper()
                if len(c) == 8:
                    code = c
                    break
            if code:
                break

            time.sleep(0.4)

        if len(code) >= 8:
            formatted_code = f"{code[:4]}-{code[4:8]}"
            return {"status": "success", "code": formatted_code}
        else:
            err = check_for_whatsapp_errors(driver)
            if err:
                return {"status": "error", "message": err}
            driver.save_screenshot("/app/wa_fail_code.png")
            return {"status": "error", "message": "کد اتصال از سمت واتساپ تولید نشد. لطفاً مجدداً شماره را بررسی کنید."}

    except Exception as e:
        if driver:
            try: driver.save_screenshot("/app/wa_error.png")
            except: pass
        return {"status": "error", "message": f"خطا در ارتباط با واتساپ: {e}"}

async def request_code(phone: str):
    # Execute Selenium synchronously in worker thread to prevent blocking FastAPI async event loop
    return await asyncio.to_thread(_sync_request_code, phone)

async def check_auth_status():
    from whatsapp_driver_manager import _wa_driver
    if _wa_driver is None:
        return {"status": "pending"}

    try:
        logged_in = await asyncio.to_thread(is_whatsapp_logged_in, _wa_driver)
        if logged_in:
            return {"status": "success", "message": "با موفقیت وارد شدید."}
        return {"status": "pending"}
    except Exception:
        return {"status": "pending"}

async def logout():
    close_shared_whatsapp_driver()
    profile_dir = "/sessions/senders/whatsapp"
    if os.path.exists(profile_dir):
        shutil.rmtree(profile_dir, ignore_errors=True)
    return {"status": "success"}

def _sync_check_session():
    # 1. Fast check if saved session exists in profile DB (instant < 5ms)
    profile_dir = "/sessions/senders/whatsapp"
    db_path = os.path.join(profile_dir, "webappsstore.sqlite")
    if os.path.exists(db_path):
        try:
            conn = sqlite3.connect(f"file:{db_path}?mode=ro", uri=True)
            cur = conn.cursor()
            cur.execute("SELECT count(*) FROM webappsstore2 WHERE scope LIKE '%whatsapp.com%' AND key LIKE '%wid%';")
            cnt = cur.fetchone()[0]
            conn.close()
            if cnt > 0:
                return {"status": "success"}
        except Exception:
            pass

    # 2. If browser driver is currently alive in memory, verify with live status
    from whatsapp_driver_manager import _wa_driver
    if _wa_driver is not None:
        try:
            if is_whatsapp_logged_in(_wa_driver):
                return {"status": "success"}
        except Exception:
            pass

    return {"status": "error"}

async def check_session():
    return await asyncio.to_thread(_sync_check_session)