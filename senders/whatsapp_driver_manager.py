import os
import shutil
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

_wa_driver = None

def get_shared_whatsapp_driver(headless=True, force_restart=False):
    global _wa_driver
    
    if force_restart and _wa_driver is not None:
        try:
            _wa_driver.quit()
        except:
            pass
        _wa_driver = None

    if _wa_driver is not None:
        # Check if driver is still alive
        try:
            _wa_driver.title
            return _wa_driver
        except:
            _wa_driver = None

    options = webdriver.FirefoxOptions()
    
    profile_dir = os.path.join(os.path.dirname(__file__), "Whatsapp_Sender", "whatsapp_session_firefox")
    if not os.path.exists(profile_dir):
        os.makedirs(profile_dir)
        
    options.add_argument("-profile")
    options.add_argument(profile_dir)
    
    if headless:
        options.add_argument("-headless")
        
    options.set_preference("dom.webdriver.enabled", False)
    options.set_preference('useAutomationExtension', False)
    # Disable DNS over HTTPS (DoH) which often fails in restricted networks
    options.set_preference("network.trr.mode", 5)
    
    try:
        _wa_driver = webdriver.Firefox(options=options)
    except Exception as e:
        # If it fails (e.g., profile locked by zombie process), we might need to delete lock files
        lock_file = os.path.join(profile_dir, ".parentlock")
        lock_file2 = os.path.join(profile_dir, "lock")
        if os.path.exists(lock_file):
            try: os.remove(lock_file)
            except: pass
        if os.path.exists(lock_file2):
            try: os.remove(lock_file2)
            except: pass
        
        _wa_driver = webdriver.Firefox(options=options)
        
    return _wa_driver

def close_shared_whatsapp_driver():
    global _wa_driver
    if _wa_driver is not None:
        try:
            _wa_driver.quit()
        except:
            pass
        _wa_driver = None

def is_whatsapp_logged_in(driver):
    try:
        # Fast check if side panel exists
        side = driver.find_elements(By.XPATH, '//span[@data-icon="chat"] | //div[@id="side"]')
        if len(side) > 0:
            return True
            
        # Check if the text "Link with phone number" exists (meaning NOT logged in)
        link_btn = driver.find_elements(By.XPATH, '//*[contains(text(), "Log in with phone number") or contains(text(), "Link with phone number") or contains(text(), "شماره")]')
        if len(link_btn) > 0:
            return False
            
        return False
    except:
        return False

