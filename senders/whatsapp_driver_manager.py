import os
import shutil
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

import json
import logging

logger = logging.getLogger(__name__)

_wa_driver = None
_last_proxy_signature = None

def get_proxy_settings():
    candidate_paths = [
        "/sessions/proxy_settings.json",
        "/var/www/sessions/proxy_settings.json",
        os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "sessions", "proxy_settings.json"),
        os.path.join(os.path.dirname(os.path.abspath(__file__)), "proxy_settings.json")
    ]
    for p in candidate_paths:
        if os.path.exists(p):
            try:
                with open(p, "r", encoding="utf-8") as f:
                    data = json.load(f)
                    if isinstance(data, dict):
                        return data
            except Exception as e:
                logger.warning(f"Error reading proxy settings from {p}: {e}")
    return {
        "enabled": False,
        "type": "socks5",
        "host": "127.0.0.1",
        "port": 1080,
        "username": "",
        "password": "",
        "apply_whatsapp": True
    }

def get_shared_whatsapp_driver(headless=True, force_restart=False):
    global _wa_driver, _last_proxy_signature
    
    proxy_cfg = get_proxy_settings()
    current_sig = f"{proxy_cfg.get('enabled')}_{proxy_cfg.get('type')}_{proxy_cfg.get('host')}_{proxy_cfg.get('port')}_{proxy_cfg.get('apply_whatsapp')}"
    
    # If proxy settings changed since last driver creation, force restart the driver
    if _wa_driver is not None and _last_proxy_signature is not None and _last_proxy_signature != current_sig:
        force_restart = True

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

    _last_proxy_signature = current_sig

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

    # --- Proxy Configuration for WhatsApp ---
    if proxy_cfg.get("enabled") and proxy_cfg.get("apply_whatsapp", True):
        ptype = str(proxy_cfg.get("type", "socks5")).lower()
        host = str(proxy_cfg.get("host", "127.0.0.1")).strip()
        try:
            port = int(proxy_cfg.get("port", 1080))
        except (ValueError, TypeError):
            port = 1080

        # In docker environment, resolve localhost / 127.0.0.1 to docker gateway
        if host in ("127.0.0.1", "localhost") and (os.path.exists("/.dockerenv") or os.path.exists("/sessions")):
            host = "172.28.0.1"

        options.set_preference("network.proxy.type", 1)
        if ptype == "socks5":
            options.set_preference("network.proxy.socks", host)
            options.set_preference("network.proxy.socks_port", port)
            options.set_preference("network.proxy.socks_version", 5)
            # Route all DNS through SOCKS5 to prevent local DNS filtering
            options.set_preference("network.proxy.socks_remote_dns", True)
        else: # http / https
            options.set_preference("network.proxy.http", host)
            options.set_preference("network.proxy.http_port", port)
            options.set_preference("network.proxy.ssl", host)
            options.set_preference("network.proxy.ssl_port", port)
            options.set_preference("network.proxy.share_proxy_settings", True)

        options.set_preference("network.proxy.no_proxies_on", "localhost, 127.0.0.1")
        logger.info(f"WhatsApp Firefox driver configured with {ptype.upper()} proxy: {host}:{port}")
    else:
        options.set_preference("network.proxy.type", 0)
        logger.info("WhatsApp Firefox driver configured with Direct connection (No proxy)")
    
    try:
        _wa_driver = webdriver.Firefox(options=options)
    except Exception as e:
        # If it fails (e.g., profile locked by zombie process), delete lock files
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


