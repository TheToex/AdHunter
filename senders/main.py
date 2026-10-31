from fastapi import FastAPI, BackgroundTasks
from pydantic import BaseModel
import uvicorn

# ایمپورت کردن ابزارهای ارسال شما
# import tools.whatsapp as whatsapp
# import tools.rubika as rubika
# import tools.bale as bale

app = FastAPI(title="Multi-Platform Sender API")

# مدلی که مشخص می‌کند چه دیتایی باید از سمت پنل وب برای ما ارسال شود
class MessagePayload(BaseModel):
    phone_number: str
    message: str


class BulkMessagePayload(BaseModel):
    phone_numbers: list[str]
    message: str
    task_id: str
    delay: int = 15

async def background_send_task(platform: str, payload: BulkMessagePayload):
    import os, time, asyncio
    from phone_utils import filter_and_deduplicate_phones
    
    task_dir = os.path.join(os.path.dirname(__file__), "tasks")
    os.makedirs(task_dir, exist_ok=True)
    log_file = os.path.join(task_dir, f"{payload.task_id}.log")
    
    def log(msg):
        with open(log_file, "a", encoding="utf-8") as f:
            f.write(msg + "\n")
            
    # Clean, validate and remove invalid/hidden/duplicate numbers from attempts list
    valid_numbers, filtered_count = filter_and_deduplicate_phones(payload.phone_numbers)
    
    if filtered_count > 0:
        log(f"<div style='color: #fbbf24;'>> [پالایش لیست] تعداد {filtered_count} شماره نامعتبر، پنهان (Hidden) یا تکراری از لیست تلاش‌ها به طور کامل حذف شدند.</div>")
    
    log(f"> [System] آغاز ارسال گروهی به {len(valid_numbers)} مخاطب معتبر در پلتفرم {platform}...")
    
    if not valid_numbers:
        log("<div style='color: #ff4d4f;'>> [توقف] هیچ شماره همراه معتبری برای ارسال یافت نشد. عملیات متوقف شد.</div>")
        return

    success = 0
    fail = 0
    
    stop_file = os.path.join(task_dir, f"{payload.task_id}.stop")
    
    for i, phone in enumerate(valid_numbers):
        # Check if stopped by user
        if os.path.exists(stop_file):
            log("<div style='color: #fbbf24;'>> [System] عملیات ارسال توسط کاربر متوقف شد.</div>")
            log("> [System] Sending finished (Stopped by user!)")
            return

        try:
            if os.path.exists(log_file):
                with open(log_file, "r", encoding="utf-8") as f:
                    if "Stopped by user" in f.read():
                        log("<div style='color: #fbbf24;'>> [System] عملیات ارسال توسط کاربر متوقف شد.</div>")
                        log("> [System] Sending finished (Stopped by user!)")
                        return
        except Exception:
            pass

        log(f"> ارسال به {phone} ({i + 1} از {len(valid_numbers)})...")
        try:
            if platform == 'whatsapp':
                res = await whatsapp_sender_api.send_message(phone, payload.message)
            elif platform == 'rubika':
                res = await rubika_sender_api.send_message(phone, payload.message)
            elif platform == 'bale':
                res = await bale_sender_api.send_message(phone, payload.message)
            else:
                raise Exception("Unknown platform")
                
            log(f"<div style='color: #4ade80;'>> [موفق] ارسال به {phone} انجام شد.</div>")
            success += 1
        except Exception as e:
            err_msg = getattr(e, 'detail', str(e))
            log(f"<div style='color: #ff4d4f;'>> [خطا] ارسال به {phone}: {err_msg}</div>")
            fail += 1
            
        if i < len(valid_numbers) - 1:
            delay = int(payload.delay)
            log(f"<div style='color: var(--text-muted); font-size: 12px;'>> صبر برای Anti-Spam ({delay} ثانیه)...</div>")
            for s in range(delay, 0, -1):
                try:
                    if os.path.exists(stop_file):
                        log("<div style='color: #fbbf24;'>> [System] عملیات ارسال توسط کاربر متوقف شد.</div>")
                        log("> [System] Sending finished (Stopped by user!)")
                        return
                    if os.path.exists(log_file):
                        with open(log_file, "r", encoding="utf-8") as f:
                            content = f.read()
                            if "Stopped by user" in content:
                                log("<div style='color: #fbbf24;'>> [System] عملیات ارسال توسط کاربر متوقف شد.</div>")
                                log("> [System] Sending finished (Stopped by user!)")
                                return
                            lines = content.splitlines(True)
                            if lines and "Anti-Spam" in lines[-1]:
                                lines[-1] = f"<div style='color: #00f0ff; font-size: 13px;'>> صبر برای Anti-Spam: {s} ثانیه تا ارسال بعدی...</div>\n"
                            else:
                                lines.append(f"<div style='color: #00f0ff; font-size: 13px;'>> صبر برای Anti-Spam: {s} ثانیه تا ارسال بعدی...</div>\n")
                        with open(log_file, "w", encoding="utf-8") as f:
                            f.writelines(lines)
                except:
                    pass
                await asyncio.sleep(1)
            
    log(f"> [System] عملیات ارسال به پایان رسید! موفق: {success} | ناموفق: {fail}")
    log("> [System] Sending finished successfully!")

@app.post("/api/send_bulk/{platform}")
async def send_bulk(platform: str, payload: BulkMessagePayload, background_tasks: BackgroundTasks):
    background_tasks.add_task(background_send_task, platform, payload)
    return {"message": "Started bulk sending", "task_id": payload.task_id}

@app.get("/")
def read_root():
    return {"status": "Sender API is running"}

@app.get("/debug_wa_screenshot")
def debug_wa_screenshot():
    from whatsapp_driver_manager import _wa_driver
    if _wa_driver:
        _wa_driver.save_screenshot("/app/wa_live.png")
        return {"url": _wa_driver.current_url, "title": _wa_driver.title, "saved": True}
    return {"status": "no driver"}

@app.get("/debug_wa_eval")
def debug_wa_eval(js: str = ""):
    from whatsapp_driver_manager import _wa_driver
    if not _wa_driver:
        return {"error": "no driver"}
    try:
        res = _wa_driver.execute_script(js)
        return {"result": res}
    except Exception as e:
        return {"error": str(e)}

@app.get("/debug_threads")
def debug_threads():
    import sys, traceback
    return {str(t): traceback.format_stack(f) for t, f in sys._current_frames().items()}

import whatsapp_sender_api
import whatsapp_auth
from whatsapp_driver_manager import get_shared_whatsapp_driver
import asyncio

@app.on_event("startup")
async def startup_event():
    # Initialize driver in background thread so it does not block the asyncio event loop
    asyncio.create_task(asyncio.to_thread(init_wa_driver))

def init_wa_driver():
    try:
        # Pre-warm the browser and navigate
        driver = get_shared_whatsapp_driver(headless=True)
        if "web.whatsapp.com" not in driver.current_url:
            driver.get("https://web.whatsapp.com/")
    except:
        pass

@app.post("/api/send/whatsapp")
async def send_whatsapp(payload: MessagePayload):
    return await whatsapp_sender_api.send_message(payload.phone_number, payload.message)

@app.post("/api/whatsapp/auth/request_code")
async def whatsapp_req_code(payload: whatsapp_auth.WhatsappRequestCode):
    return await whatsapp_auth.request_code(payload.phone)

@app.get("/api/whatsapp/auth/status")
async def whatsapp_status():
    return await whatsapp_auth.check_auth_status()

@app.get("/api/whatsapp/auth/logout")
async def whatsapp_logout():
    return await whatsapp_auth.logout()

@app.get("/api/whatsapp/auth/check_session")
async def whatsapp_check_session():
    return await whatsapp_auth.check_session()

@app.get("/api/whatsapp/auth/reset")
async def whatsapp_reset():
    return await whatsapp_auth.reset_whatsapp()

@app.post("/api/whatsapp/proxy/reload")
async def whatsapp_reload_proxy():
    import whatsapp_driver_manager
    try:
        if whatsapp_driver_manager._wa_driver is not None:
            try:
                whatsapp_driver_manager._wa_driver.quit()
            except Exception:
                pass
            whatsapp_driver_manager._wa_driver = None
        whatsapp_driver_manager._last_proxy_signature = None
        return {"status": "success", "message": "WhatsApp driver reset with updated proxy settings"}
    except Exception as e:
        return {"status": "error", "message": str(e)}



@app.post("/api/send/rubika")
async def send_rubika(payload: MessagePayload):
    return await rubika_sender_api.send_message(payload.phone_number, payload.message)

import bale_sender_api
import rubika_sender_api
import rubika_auth

@app.post("/api/send/bale")
async def send_bale(payload: MessagePayload):
    return await bale_sender_api.send_message(payload.phone_number, payload.message)



#@app.post("/api/bale/auth/request_code")

#@app.post("/api/bale/auth/verify_code")


@app.post("/api/rubika/auth/request_code")
async def rubika_request_code(payload: rubika_auth.RubikaRequestCode):
    return await rubika_auth.request_code(payload.phone)

@app.post("/api/rubika/auth/verify_code")
async def rubika_verify_code(payload: rubika_auth.RubikaVerifyCode):
    return await rubika_auth.verify_code(payload.phone, payload.code, payload.transaction_hash)

# --- BALE AUTH ENDPOINTS ---
import bale_auth

@app.post("/api/bale/auth/request_code")
async def bale_request_code(payload: bale_auth.BaleRequestCode):
    return await bale_auth.request_code(payload.phone)

@app.post("/api/bale/auth/verify_code")
async def bale_verify_code(payload: bale_auth.BaleVerifyCode):
    return await bale_auth.verify_code(payload.phone, payload.code, payload.transaction_hash)
