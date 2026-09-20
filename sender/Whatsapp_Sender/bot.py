import time
import json
import os
import urllib.parse
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.common.keys import Keys

# متغیر سراسری برای وقفه زمانی بین ارسال هر پیام (به ثانیه)
DELAY_BETWEEN_MESSAGES = 15

def get_whatsapp_driver():
    print("⏳ Starting Firefox Browser (Selenium)...")
    options = webdriver.FirefoxOptions()
    
    # پوشه‌ای برای ذخیره سشن (Session) فایرفاکس
    profile_dir = os.path.join(os.getcwd(), "whatsapp_session_firefox")
    if not os.path.exists(profile_dir):
        os.makedirs(profile_dir)
        
    options.add_argument("-profile")
    options.add_argument(profile_dir)
    
    # تنظیمات برای جلوگیری از تشخیص خودکار ربات بودن
    options.set_preference("dom.webdriver.enabled", False)
    options.set_preference('useAutomationExtension', False)
    
    # نسخه های جدید Selenium به طور خودکار geckodriver را دانلود و مدیریت می‌کنند
    driver = webdriver.Firefox(options=options)
    return driver

def login_whatsapp(driver):
    driver.get("https://web.whatsapp.com/")
    print("⏳ Waiting for WhatsApp Web to load...")
    
    # بررسی اینکه آیا از قبل لاگین هستیم یا صفحه لاگین/QR است
    try:
        WebDriverWait(driver, 15).until(
            EC.presence_of_element_located((By.XPATH, '//canvas[@aria-label="Scan me!"] | //div[@contenteditable="true"] | //span[@data-icon="chat"]'))
        )
    except:
        pass
        
    logged_in = len(driver.find_elements(By.XPATH, '//span[@data-icon="chat"] | //div[@id="side"]')) > 0
    if logged_in:
        print("✅ Already logged in using saved session!")
        return True
        
    print("⚠️ You are not logged in.")
    
    try:
        # کلیک روی دکمه Link with phone number
        print("⏳ Attempting to login with phone number...")
        for _ in range(3):
            try:
                link_button = WebDriverWait(driver, 15).until(
                    EC.element_to_be_clickable((By.XPATH, '//*[contains(text(), "Link with phone number")]'))
                )
                time.sleep(1) # تاخیر برای لود کامل صفحه و جلوگیری از استیل شدن المان
                link_button.click()
                break
            except Exception:
                time.sleep(1)
        
        print("\n" + "="*50)
        phone_number = input("📱 Please enter your WhatsApp number (e.g. +989123456789): ").strip()
        print("="*50 + "\n")
        
        # واتساپ معمولاً دو فیلد Input دارد: کد کشور و شماره
        time.sleep(2)
        inputs = driver.find_elements(By.XPATH, '//input')
        
        if len(inputs) >= 2:
            country_input = inputs[0]
            number_input = inputs[1]
            
            # پاک کردن کد کشور پیش فرض
            country_input.send_keys(Keys.CONTROL + "a")
            country_input.send_keys(Keys.BACKSPACE)
            
            if phone_number.startswith("+"):
                if phone_number.startswith("+98"):
                    country_input.send_keys("98")
                    number_input.send_keys(phone_number[3:])
                else:
                    country_input.send_keys(phone_number[1:3])
                    number_input.send_keys(phone_number[3:])
            else:
                number_input.send_keys(phone_number)
        else:
            inputs[0].send_keys(phone_number)
            
        # دکمه Next
        next_button = driver.find_element(By.XPATH, '//*[contains(text(), "Next")]/ancestor::div[@role="button"] | //button[contains(., "Next")] | //div[@role="button" and contains(., "Next")]')
        next_button.click()
        
        # استخراج کد 8 رقمی
        print("⏳ Waiting for pairing code...")
        WebDriverWait(driver, 15).until(
            EC.presence_of_element_located((By.XPATH, '//div[@data-testid="link-device-phone-number-code-screen-instructions"] | //div[contains(@aria-details, "instructions")] | //div[@dir="ltr"]'))
        )
        time.sleep(2)
        
        # کدها معمولا داخل تگ های span جداگانه هستند
        spans = driver.find_elements(By.XPATH, '//div[@data-testid="link-device-phone-number-code-screen-instructions"]//span | //div[contains(@aria-details, "instructions")]//span | //div[@dir="ltr"]//span')
        
        if len(spans) < 8:
            spans = driver.find_elements(By.XPATH, '//div[@aria-live="polite"]//span')
            
        code = "".join([el.text for el in spans if el.text.strip() != "" and len(el.text.strip()) == 1])
        if len(code) >= 8:
            formatted_code = f"{code[:4]}-{code[4:8]}"
        else:
            formatted_code = "COULD NOT EXTRACT. PLEASE LOOK AT THE BROWSER."
            
        print("\n" + "🌟"*20)
        print("🚀 PAIRING CODE GENERATED!")
        print(f"👉 Code:  {formatted_code}  👈")
        print("1. Open WhatsApp on your phone")
        print("2. Tap Menu (⋮) or Settings -> Linked Devices")
        print("3. Tap 'Link a Device'")
        print("4. Tap 'Link with phone number instead' at the bottom")
        print("5. Enter the code above")
        print("🌟"*20 + "\n")
        
        print("⏳ Waiting for you to enter the code on your phone (this might take a minute)...")
        WebDriverWait(driver, 120).until(
            EC.presence_of_element_located((By.XPATH, '//span[@data-icon="chat"] | //div[@id="side"]'))
        )
        print("✅ Login successful! Session saved.")
        return True
        
    except Exception as e:
        print(f"\n❌ Phone login automation failed: {e}")
        print("\n🔄 FALLBACK: Please scan the QR code manually in the opened browser within 60 seconds...")
        try:
            # در صورتی که روش با شماره ناموفق بود، کاربر میتواند کیوآر کد را اسکن کند
            WebDriverWait(driver, 60).until(
                EC.presence_of_element_located((By.XPATH, '//span[@data-icon="chat"] | //div[@id="side"]'))
            )
            print("✅ Login successful via QR code! Session saved.")
            return True
        except:
            print("❌ Login timed out. Please restart the script.")
            return False

def main():
    print("🤖 WhatsApp Message Sender Script with Selenium 🤖\n")

    json_path = input("Please enter the path to the JSON file containing numbers (e.g. data.json): ").strip()
    if not os.path.exists(json_path):
        print(f"❌ Error: File '{json_path}' not found.")
        return

    msg_path = "message.txt"
    if not os.path.exists(msg_path):
        print(f"❌ Error: File '{msg_path}' not found.")
        return
        
    with open(msg_path, "r", encoding="utf-8") as f:
        message_text = f.read().strip()
        
    if not message_text:
        print("❌ Error: message.txt file is empty.")
        return

    valid_phones = []
    invalid_keywords = {"hidden", "none", "", "null", "undefined"}
    
    try:
        with open(json_path, "r", encoding="utf-8") as f:
            data = json.load(f)
            if isinstance(data, list):
                for item in data:
                    if not isinstance(item, dict): continue
                    phone = item.get("phone")
                    if phone is not None:
                        phone_str = str(phone).strip().lower()
                        if phone_str in invalid_keywords: continue
                        import re
                        phone_digits = re.sub(r'\D', '', phone_str)
                        if not phone_digits: continue
                        
                        if phone_digits.startswith("09") and len(phone_digits) == 11:
                            phone_formatted = "+98" + phone_digits[1:]
                        elif phone_digits.startswith("989") and len(phone_digits) == 12:
                            phone_formatted = "+" + phone_digits
                        elif phone_digits.startswith("9") and len(phone_digits) == 10:
                            phone_formatted = "+98" + phone_digits
                        else:
                            continue
                        valid_phones.append(phone_formatted)
            else:
                print("❌ Error: Invalid JSON structure.")
                return
    except Exception as e:
        print(f"❌ Error reading JSON: {e}")
        return

    if not valid_phones:
        print("No numbers found to send. Exiting.")
        return
        
    driver = None
    try:
        driver = get_whatsapp_driver()
        is_logged_in = login_whatsapp(driver)
        
        if not is_logged_in:
            return
            
        print("\n⏳ Starting to send messages...\n")
        success_count = 0
        fail_count = 0
        
        for idx, phone in enumerate(valid_phones, start=1):
            print(f"[{idx}/{len(valid_phones)}] 📤 Sending message to {phone} ...")
            
            phone_digits = phone.replace("+", "")
            encoded_text = urllib.parse.quote(message_text)
            url = f"https://web.whatsapp.com/send?phone={phone_digits}&text={encoded_text}"
            driver.get(url)
            
            send_success = False
            try:
                start_time = time.time()
                while time.time() - start_time < 25:
                    # چک کردن ارور نامعتبر بودن شماره
                    try:
                        # محدود کردن به متنی که دقیقاً در پاپ‌آپ خطای واتساپ نمایش داده می‌شود
                        error_text = driver.find_element(By.XPATH, '//div[contains(text(), "shared via url is invalid")]')
                        if error_text.is_displayed():
                            print(f"  └ ⚠️ This number is not registered on WhatsApp.")
                            break
                    except:
                        pass
                        
                    # چک کردن ظاهر شدن دکمه ارسال
                    try:
                        send_button = driver.find_element(By.XPATH, '//button[@aria-label="Send"] | //span[@data-icon="send"]/..')
                        time.sleep(1) # تاخیر کوچک برای اطمینان از تایپ کامل پیام
                        send_button.click()
                        print(f"  └ ✅ Message sent successfully.")
                        send_success = True
                        break
                    except:
                        pass
                    
                    time.sleep(1)
                    
                if not send_success:
                    print(f"  └ ❌ Failed to send (Timeout or Invalid number).")
                    
            except Exception as e:
                print(f"  └ ❌ Error during sending: {e}")
                
            if send_success:
                success_count += 1
            else:
                fail_count += 1
                
            if idx < len(valid_phones):
                time.sleep(DELAY_BETWEEN_MESSAGES)
                
    except Exception as e:
        print(f"❌ Fatal Error: {e}")
    finally:
        print("\n" + "="*30)
        print("📊 Final Message Sending Report:")
        print(f"🔹 Total processed: {len(valid_phones)}")
        print(f"✅ Successful sends: {success_count}")
        print(f"❌ Failed sends: {fail_count}")
        print("="*30)
        
        if driver:
            try:
                print("Closing browser in 5 seconds...")
                time.sleep(5)
                driver.quit()
            except:
                pass

if __name__ == "__main__":
    try:
        main()
    except KeyboardInterrupt:
        print("\n🛑 Program stopped by user.")
