import os
import urllib.parse
import shutil
import asyncio
import time
from fastapi import HTTPException
from pydantic import BaseModel
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.common.keys import Keys

from whatsapp_driver_manager import get_shared_whatsapp_driver, close_shared_whatsapp_driver, is_whatsapp_logged_in

class WhatsappRequestCode(BaseModel):
    phone: str

async def request_code(phone: str):
    try:
        # User requested to clear previous session
        await logout()
        driver = get_shared_whatsapp_driver(headless=True)
        
        driver.set_page_load_timeout(30)
        try:
            driver.get("https://web.whatsapp.com/")
        except Exception:
            pass
        
        # Wait up to 60 seconds for the "Link with phone number" button or chat panel
        try:
            WebDriverWait(driver, 40).until(
                EC.presence_of_element_located((By.XPATH, '//span[@data-icon="chat"] | //div[@id="side"] | //*[contains(text(), "Log in with phone number") or contains(text(), "Link with phone number") or contains(text(), "شماره")]'))
            )
        except:
            pass
            
        if is_whatsapp_logged_in(driver):
            return {"status": "error", "message": "شما از قبل وارد شده‌اید."}
            
        # Click "Link with phone number"
        transitioned = False
        start_wait = time.time()
        while time.time() - start_wait < 30:
            els = driver.find_elements(By.XPATH, '//*[contains(text(), "Log in with phone number") or contains(text(), "Link with phone number") or contains(text(), "شماره")]')
            for el in els:
                try:
                    el.click()
                except:
                    pass
            
            # Check if transitioned to Next screen
            try:
                WebDriverWait(driver, 2).until(
                    EC.visibility_of_element_located((By.XPATH, '//*[contains(text(), "Enter phone number") or contains(text(), "شماره")]'))
                )
                transitioned = True
                break
            except:
                pass
            time.sleep(1)
            
        if not transitioned:
            driver.save_screenshot("wa_fail_transition.png")
            return {"status": "error", "message": "دکمه اتصال با شماره یافت نشد یا صفحه تغییر نکرد. لطفا دوباره تلاش کنید."}
            
        # We are on the second screen. Find the input field.
        WebDriverWait(driver, 10).until(lambda d: len(d.find_elements(By.XPATH, '//input')) >= 1)
        inputs = driver.find_elements(By.XPATH, '//input')
        
        inputs[0].send_keys(Keys.CONTROL, "a")
        inputs[0].send_keys(Keys.BACKSPACE)
        
                # WhatsApp now uses a single input field
        phone_str = str(phone).strip()
        if phone_str.startswith("09") and len(phone_str) == 11:
            country = "98"
            number = phone_str[1:]
        elif phone_str.startswith("+"):
            country = phone_str[1:3]
            number = phone_str[3:]
        elif phone_str.startswith("98"):
            country = "98"
            number = phone_str[2:]
        else:
            country = "98"
            number = phone_str

        full_number = f"+{country}{number}"
        inputs[0].send_keys(full_number)
        time.sleep(1)
        
        # Click Next
        clicked_next = False
        start_wait_next = time.time()
        while time.time() - start_wait_next < 10:
            els = driver.find_elements(By.XPATH, '//*[contains(text(), "Next") or contains(text(), "بعدی")]')
            for el in els:
                try:
                    el.click()
                    clicked_next = True
                    break
                except:
                    pass
            if clicked_next:
                break
            time.sleep(1)
            
        if not clicked_next:
            driver.save_screenshot("wa_fail_next.png")
            return {"status": "error", "message": "دکمه بعدی یافت نشد."}
        
        # Wait up to 20 seconds for the code to be generated
        code = ""
        start_wait = time.time()
        while time.time() - start_wait < 20:
            spans = driver.find_elements(By.XPATH, '//div[@data-testid="link-device-phone-number-code-screen-instructions"]//span | //div[contains(@aria-details, "instructions")]//span | //div[@dir="ltr"]//span | //div[@aria-live="polite"]//span')
            raw_str = "".join([el.text for el in spans if el.text.strip() != "" and len(el.text.strip()) == 1])
            # WhatsApp codes are alphanumeric. Filter out dashes or spaces.
            import re
            code_str = re.sub(r'[^A-Za-z0-9]', '', raw_str).upper()
            if len(code_str) >= 8:
                code = code_str
                break
            time.sleep(1)
            
        if len(code) >= 8:
            formatted_code = f"{code[:4]}-{code[4:8]}"
            return {"status": "success", "code": formatted_code}
        else:
            raise Exception("کد استخراج نشد. لطفاً دوباره تلاش کنید.")
            
    except Exception as e:
        driver.save_screenshot("wa_fail2_screenshot.png")
        return {"status": "error", "message": f"خطا در ارتباط با واتساپ: {e}"}

async def check_auth_status():
    try:
        driver = get_shared_whatsapp_driver(headless=True)
        if is_whatsapp_logged_in(driver):
            return {"status": "success", "message": "با موفقیت وارد شدید."}
        else:
            return {"status": "pending"}
    except:
        return {"status": "pending"}

async def logout():
    close_shared_whatsapp_driver()
            
    profile_dir = os.path.join(os.path.dirname(__file__), "Whatsapp_Sender", "whatsapp_session_firefox")
    if os.path.exists(profile_dir):
        shutil.rmtree(profile_dir, ignore_errors=True)
        
    return {"status": "success"}

async def check_session():
    try:
        from whatsapp_driver_manager import _wa_driver
        if _wa_driver is None:
            profile_dir = os.path.join(os.path.dirname(__file__), "Whatsapp_Sender", "whatsapp_session_firefox")
            indexeddb_path = os.path.join(profile_dir, "storage", "default", "https+++web.whatsapp.com")
            if os.path.exists(indexeddb_path) and len(os.listdir(indexeddb_path)) > 0:
                return {"status": "success", "note": "fast_check"}

        driver = get_shared_whatsapp_driver(headless=True)
        
        # If we are not already on whatsapp web, navigate there
        if "web.whatsapp.com" not in driver.current_url:
            driver.set_page_load_timeout(10)
            try:
                driver.get("https://web.whatsapp.com/")
            except:
                pass
            try:
                # WhatsApp Web takes a long time to load from IndexedDB on a fresh start
                WebDriverWait(driver, 30).until(
                    EC.presence_of_element_located((By.XPATH, '//span[@data-icon="chat"] | //div[@id="side"] | //*[contains(text(), "Log in with phone number") or contains(text(), "Link with phone number") or contains(text(), "شماره")]'))
                )
            except:
                pass
                
        if is_whatsapp_logged_in(driver):
            return {"status": "success"}
        else:
            return {"status": "error"}
    except:
        return {"status": "error"}