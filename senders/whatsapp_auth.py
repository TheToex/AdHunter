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
    try:
        title = (driver.title or "").lower()
        if any(term in title for term in ["unable to connect", "problem loading page", "server not found", "connection timed out", "secure connection failed"]):
            return "عدم دسترسی به سرور واتساپ (Unable to connect). لطفاً وضعیت فعال بودن پروکسی و اینترنت را بررسی کنید."
        
        # Check body text for network error
        body_els = driver.find_elements(By.XPATH, "//*[contains(text(), 'Unable to connect') or contains(text(), 'The connection has timed out') or contains(text(), 'Proxy Server Refused Connection')]")
        if any(e.is_displayed() for e in body_els):
            return "عدم برقراری ارتباط با واتساپ (خطای شبکه/پروکسی). لطفاً وضعیت پروکسی را در تنظیمات بررسی کنید."
    except Exception:
        pass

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
                        time.sleep(0.3)
                        return {"status": "success"}
                except Exception:
                    pass
            qr_links = _wa_driver.find_elements(By.XPATH, '//*[contains(text(), "Log in with QR code") or contains(text(), "QR")]')
            for el in qr_links:
                try:
                    if el.is_displayed():
                        el.click()
                        time.sleep(0.3)
                        return {"status": "success"}
                except Exception:
                    pass
            _wa_driver.get("https://web.whatsapp.com/")
    except Exception:
        pass
    return {"status": "success"}

async def reset_whatsapp():
    return await asyncio.to_thread(_sync_reset_whatsapp)

def extract_pairing_code(driver):
    if not driver:
        return None

    # Strategy 1: Fast JS DOM inspection (checks for spinner, 4-4 dash pattern, and character boxes)
    try:
        js_code = driver.execute_script("""
            try {
                // If a loading spinner is visible inside the code box, the code is still generating
                const spinner = document.querySelector('[role="status"], [aria-label*="Loading"], circle, svg.x10l6tqk');
                const bodyText = document.body.innerText || '';

                // 1. Check for standard 4 chars - 4 chars pattern: LM3J-FCFT or LM3J - FCFT
                const match = bodyText.match(/\\b([A-Za-z0-9]{4})\\s*-\\s*([A-Za-z0-9]{4})\\b/);
                if (match) {
                    const c = (match[1] + match[2]).toUpperCase();
                    if (!c.includes('STEP') && c !== '11223344') return c;
                }

                // If a spinner is active in the code container, do not mistake step numbers for code
                if (spinner && (bodyText.includes('Enter code on phone') || bodyText.includes('Linking WhatsApp'))) {
                    return null;
                }
                
                // 2. Check for individual character boxes inside link-device code screen
                const codeContainers = document.querySelectorAll(
                    '[data-testid="link-device-phone-number-code-screen-instructions"], ' +
                    '[aria-details*="instruction"], [dir="ltr"], div[aria-live="polite"]'
                );
                for (const container of codeContainers) {
                    const spans = Array.from(container.querySelectorAll('span, div'));
                    const chars = [];
                    for (const el of spans) {
                        const t = (el.innerText || el.textContent || '').trim();
                        if (t.length === 1 && /[A-Za-z0-9]/.test(t) && el.children.length === 0) {
                            chars.push(t);
                        }
                    }
                    if (chars.length >= 8) {
                        const cand = chars.slice(0, 8).join('').toUpperCase();
                        if (/[A-Z]/.test(cand) || cand !== '11223344') {
                            return cand;
                        }
                    }
                }
            } catch (e) {
                return null;
            }
            return null;
        """)
        if js_code and len(js_code) == 8:
            return js_code.upper()
    except Exception:
        pass

    # Strategy 2: Page text regex matching 4-4 or 8 single characters
    try:
        body_text = driver.find_element(By.TAG_NAME, "body").text
        m = re.search(r'\b([A-Za-z0-9]{4})\s*-\s*([A-Za-z0-9]{4})\b', body_text)
        if m:
            c = (m.group(1) + m.group(2)).upper()
            if c != '11223344':
                return c
        m2 = re.search(r'\b([A-Za-z0-9])\s*\n?\s*([A-Za-z0-9])\s*\n?\s*([A-Za-z0-9])\s*\n?\s*([A-Za-z0-9])\s*\n?\s*-\s*\n?\s*([A-Za-z0-9])\s*\n?\s*([A-Za-z0-9])\s*\n?\s*([A-Za-z0-9])\s*\n?\s*([A-Za-z0-9])\b', body_text)
        if m2:
            c2 = "".join(m2.groups()).upper()
            if c2 != '11223344':
                return c2
    except Exception:
        pass

    # Strategy 3: Elements with dash or spans inside code instructions
    try:
        spans = driver.find_elements(By.XPATH, '//div[@data-testid="link-device-phone-number-code-screen-instructions"]//span | //div[contains(@aria-details, "instructions")]//span | //div[@dir="ltr"]//span | //div[@aria-live="polite"]//span')
        raw_str = "".join([s.text for s in spans if s.text.strip() != "" and len(s.text.strip()) == 1])
        code_str = re.sub(r'[^A-Za-z0-9]', '', raw_str).upper()
        if len(code_str) >= 8 and code_str != '11223344':
            return code_str[:8]
    except Exception:
        pass

    try:
        code_boxes = driver.find_elements(By.XPATH, '//*[contains(text(), "-") and string-length(normalize-space(text())) >= 8 and string-length(normalize-space(text())) <= 12]')
        for b in code_boxes:
            c = re.sub(r'[^A-Za-z0-9]', '', b.text).upper()
            if len(c) == 8 and c != '11223344':
                return c
    except Exception:
        pass

    return None

def _sync_request_code(phone: str):
    driver = None
    try:
        driver = get_shared_whatsapp_driver(headless=True)
        driver.set_page_load_timeout(35)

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

        # Check if we need to navigate or reload web.whatsapp.com
        need_nav = False
        curr_url = driver.current_url or ""
        curr_title = (driver.title or "").lower()

        if "web.whatsapp.com" not in curr_url:
            need_nav = True
        elif any(term in curr_title for term in ["problem loading page", "unable to connect", "server not found", "connection timed out"]):
            need_nav = True
        else:
            try:
                body_len = len(driver.find_element(By.TAG_NAME, "body").text.strip())
                if body_len < 10:
                    need_nav = True
            except Exception:
                need_nav = True

        if need_nav:
            try:
                driver.get("https://web.whatsapp.com/")
            except Exception as e:
                pass

            # Wait up to 15s for WhatsApp Web to render
            nav_start = time.time()
            while time.time() - nav_start < 15:
                curr_title = (driver.title or "").lower()
                if "whatsapp" in curr_title and "problem" not in curr_title and "unable" not in curr_title:
                    break
                if any(term in curr_title for term in ["problem loading page", "unable to connect"]) and (time.time() - nav_start > 5):
                    try:
                        driver.refresh()
                    except Exception:
                        pass
                time.sleep(1)

        # Check for immediate rate-limit modal or network error
        err = check_for_whatsapp_errors(driver)
        if err:
            # Try one recovery reload before giving up
            try:
                driver.get("https://web.whatsapp.com/")
                time.sleep(4)
                err = check_for_whatsapp_errors(driver)
            except Exception:
                pass
            if err:
                return {"status": "error", "message": err}

        # Check if already on the pairing code / "Enter code on phone" screen
        body_text = ""
        try:
            body_text = driver.find_element(By.TAG_NAME, "body").text
        except Exception:
            pass

        clean_target = re.sub(r'\D', '', str(phone).strip())
        target_suffix = clean_target[-9:] if len(clean_target) >= 9 else clean_target
        is_code_screen = "Enter code on phone" in body_text or "(edit)" in body_text
        is_same_phone = target_suffix in re.sub(r'\D', '', body_text) if target_suffix else False

        # If the code is ALREADY displayed on screen for this phone, return immediately!
        if is_code_screen and is_same_phone:
            existing_code = extract_pairing_code(driver)
            if existing_code and len(existing_code) >= 8:
                formatted_code = f"{existing_code[:4]}-{existing_code[4:8]}"
                return {"status": "success", "code": formatted_code}
            # Screen is already loading for this phone, skip typing phone and wait for code
            skip_to_code = True
        else:
            skip_to_code = False
            # If on code screen but for a different phone or stuck, click (edit)
            if is_code_screen:
                edit_links = driver.find_elements(By.XPATH, '//*[text()="(edit)" or contains(text(), "edit") or contains(text(), "ویرایش")]')
                for el in edit_links:
                    try:
                        if el.is_displayed():
                            el.click()
                            time.sleep(0.5)
                            break
                    except Exception:
                        pass

        if not skip_to_code:
            # Step 1: Ensure we are on the phone input screen
            start_t = time.time()
            input_field = None
            while time.time() - start_t < 15:
                err = check_for_whatsapp_errors(driver)
                if err:
                    return {"status": "error", "message": err}

                # Check if phone number input is present
                phone_inputs = driver.find_elements(By.XPATH, '//input[@data-testid="phone-number-input" or @aria-label="Type your phone number to log in to WhatsApp"]')
                displayed_inputs = [i for i in phone_inputs if i.is_displayed()]
                if displayed_inputs:
                    input_field = displayed_inputs[0]
                    break

                # If not yet on phone input screen, look for "Log in with phone number" link
                link_btns = driver.find_elements(By.XPATH, '//*[contains(text(), "Log in with phone number") or contains(text(), "Link with phone number") or contains(text(), "شماره")]')
                for el in link_btns:
                    try:
                        if el.is_displayed():
                            el.click()
                            time.sleep(0.5)
                            break
                    except Exception:
                        pass

                time.sleep(0.3)

            if not input_field:
                err = check_for_whatsapp_errors(driver)
                if err:
                    return {"status": "error", "message": err}
                driver.save_screenshot("/app/wa_fail_transition.png")
                return {"status": "error", "message": "دکمه اتصال با شماره یافت نشد یا صفحه تغییر نکرد. لطفاً دوباره تلاش کنید."}

            # Step 2: Format and enter phone number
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
            elif raw_digits.startswith("0") and len(raw_digits) >= 10:
                number = raw_digits[1:]
                country = "98"
            else:
                number = raw_digits
                country = "98"

            full_number = f"+{country}{number}"
            input_field.click()
            time.sleep(0.1)
            input_field.send_keys(Keys.CONTROL, "a")
            input_field.send_keys(Keys.BACKSPACE)
            time.sleep(0.1)
            input_field.send_keys(full_number)
            time.sleep(0.4)

            # Check for error before next
            err = check_for_whatsapp_errors(driver)
            if err:
                return {"status": "error", "message": err}

            # Step 3: Click Next and verify transition to pairing code screen
            clicked_next = False
            start_next = time.time()
            while time.time() - start_next < 20:
                err = check_for_whatsapp_errors(driver)
                if err:
                    return {"status": "error", "message": err}

                # Check if already transitioned to the code/instructions screen
                curr_body = ""
                try:
                    curr_body = driver.find_element(By.TAG_NAME, "body").text
                except Exception:
                    pass

                if "Enter code on phone" in curr_body or "(edit)" in curr_body:
                    clicked_next = True
                    break

                next_btns = driver.find_elements(By.XPATH, '//button[normalize-space(.)="Next" or contains(., "Next") or contains(., "بعدی")]')
                for el in next_btns:
                    try:
                        if el.is_displayed() and el.is_enabled():
                            try:
                                driver.execute_script("arguments[0].click();", el)
                            except Exception:
                                el.click()
                            time.sleep(0.5)
                            break
                    except Exception:
                        pass

                # Fallback: also send ENTER on the input field if still on input screen
                if time.time() - start_next > 2 and input_field:
                    try:
                        input_field.send_keys(Keys.ENTER)
                    except Exception:
                        pass

                time.sleep(0.5)

            if not clicked_next:
                err = check_for_whatsapp_errors(driver)
                if err:
                    return {"status": "error", "message": err}
                driver.save_screenshot("/app/wa_fail_next.png")
                return {"status": "error", "message": "دکمه بعدی در صفحه یافت نشد."}

        # Step 4: Extract pairing code (wait up to 75s for proxy latency and WebSocket exchange)
        code = ""
        start_code = time.time()
        while time.time() - start_code < 75:
            err = check_for_whatsapp_errors(driver)
            if err:
                return {"status": "error", "message": err}

            extracted = extract_pairing_code(driver)
            if extracted and len(extracted) >= 8:
                code = extracted[:8]
                break

            time.sleep(0.5)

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
        if "invalid session id" in str(e).lower() or "tried to run command without establishing a connection" in str(e).lower():
            close_shared_whatsapp_driver()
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