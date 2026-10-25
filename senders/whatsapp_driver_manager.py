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
    
    profile_dir = "/sessions/senders/whatsapp"
    if not os.path.exists(profile_dir):
        os.makedirs(profile_dir)
        
    options.add_argument("-profile")
    options.add_argument(profile_dir)
    
    if headless:
        options.add_argument("-headless")
    
    options.add_argument("--width=1920")
    options.add_argument("--height=1080")
    options.page_load_strategy = "eager"
        
    options.set_preference("dom.webdriver.enabled", False)
    options.set_preference('useAutomationExtension', False)
    options.set_preference("browser.cache.disk.enable", True)
    options.set_preference("browser.cache.memory.enable", True)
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
        if not driver:
            return False
            
        # 1. Fast check via localStorage (detects immediately upon pairing before chats finish syncing)
        try:
            has_wid = driver.execute_script("""
                try {
                    return !!(window.localStorage && (
                        window.localStorage.getItem('last-wid') ||
                        window.localStorage.getItem('last-wid-md') ||
                        window.localStorage.getItem('WAToken1')
                    ));
                } catch(e) {
                    return null;
                }
            """)
            if has_wid is True:
                return True
        except:
            pass

        # 2. Fast check if side panel or chat icon exists
        side = driver.find_elements(By.XPATH, '//span[@data-icon="chat"] | //div[@id="side"]')
        if len(side) > 0:
            return True
            
        # 3. Check if syncing/loading chats screen is active (user confirmed code on phone)
        syncing = driver.find_elements(By.XPATH, '//*[contains(text(), "Loading your chats") or contains(text(), "در حال بارگیری") or @role="progressbar"]')
        if len(syncing) > 0:
            return True

        # 4. Check if the login screen is showing (meaning NOT logged in)
        link_btn = driver.find_elements(By.XPATH, '//*[contains(text(), "Log in with phone number") or contains(text(), "Link with phone number") or contains(text(), "Scan to log in") or contains(text(), "شماره")]')
        if len(link_btn) > 0:
            return False
            
        return False
    except:
        return False


