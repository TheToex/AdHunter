import os
import urllib.parse
from fastapi import HTTPException
import asyncio
import time
import re
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

from whatsapp_driver_manager import get_shared_whatsapp_driver, is_whatsapp_logged_in

async def send_message(phone_number: str, message_text: str):
    phone_str = str(phone_number).strip().lower()
    phone_digits = re.sub(r'\D', '', phone_str)
    
    if phone_digits.startswith("09") and len(phone_digits) == 11:
        phone_formatted = "98" + phone_digits[1:]
    elif phone_digits.startswith("989") and len(phone_digits) == 12:
        phone_formatted = phone_digits
    elif phone_digits.startswith("9") and len(phone_digits) == 10:
        phone_formatted = "98" + phone_digits
    else:
        raise HTTPException(status_code=400, detail="فرمت شماره نامعتبر است.")
        
    try:
        driver = get_shared_whatsapp_driver(headless=True)
        # We need to make sure we are actually on whatsapp and logged in.
        # But wait, checking if logged in on every send might slow it down if it's already there.
        # We can just try to navigate to the send URL and if it fails to find the chat/send button, we handle it.
        # However, checking is_whatsapp_logged_in is fast if we're already logged in.
        if "web.whatsapp.com" not in driver.current_url:
            driver.get("https://web.whatsapp.com/")
            WebDriverWait(driver, 20).until(
                EC.presence_of_element_located((By.XPATH, '//span[@data-icon="chat"] | //div[@id="side"] | //span[@role="button" and contains(text(), "Link with phone number")]'))
            )
            
        if not is_whatsapp_logged_in(driver):
            raise HTTPException(status_code=401, detail="نشست واتساپ معتبر نیست. لطفا مجددا لاگین کنید.")
            
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=401, detail="خطا در ارتباط با مرورگر. لطفا وضعیت نشست را بررسی کنید.")
            
    encoded_text = urllib.parse.quote(message_text)
    url = f"https://web.whatsapp.com/send?phone={phone_formatted}&text={encoded_text}"
    driver.get(url)
    
    send_success = False
    error_msg = ""
    start_time = time.time()
    
    while time.time() - start_time < 20:
        # Check invalid number
        try:
            error_text = driver.find_element(By.XPATH, '//div[contains(text(), "shared via url is invalid") or contains(text(), "Phone number shared via url is invalid")]')
            if error_text.is_displayed():
                error_msg = "شماره در واتساپ عضو نیست."
                break
        except:
            pass
            
        # Check send button
        try:
            send_button = driver.find_element(By.XPATH, '//button[@aria-label="Send"] | //span[@data-icon="send"]/..')
            # Wait for text to fully appear in textarea to prevent truncated sends
            time.sleep(1) 
            send_button.click()
            time.sleep(0.5)
            send_success = True
            break
        except:
            pass
            
        await asyncio.sleep(0.5)
        
    if send_success:
        return {"status": "success", "message": "ارسال با موفقیت انجام شد."}
    else:
        if not error_msg:
            error_msg = "خطا در ارسال پیام (احتمالاً شماره نامعتبر است)."
        raise HTTPException(status_code=400, detail=error_msg)
