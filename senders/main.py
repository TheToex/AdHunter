from fastapi import FastAPI, BackgroundTasks, HTTPException
from pydantic import BaseModel
import uvicorn
import bale_sender_api
import bale_auth

app = FastAPI(title="Bale Sender API")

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
    
    log(f"> [System] آغاز ارسال گروهی به {len(valid_numbers)} مخاطب معتبر در پیام‌رسان بله...")
    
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
            if platform == 'bale':
                res = await bale_sender_api.send_message(phone, payload.message)
            else:
                raise Exception(f"Unsupported platform: {platform}. Only 'bale' is supported.")
                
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
    if platform != 'bale':
        raise HTTPException(status_code=400, detail=f"Unsupported platform: {platform}. Only 'bale' is supported.")
    background_tasks.add_task(background_send_task, platform, payload)
    return {"message": "Started bulk sending", "task_id": payload.task_id}

@app.get("/")
def read_root():
    return {"status": "Bale Sender API is running"}

@app.post("/api/send/bale")
async def send_bale(payload: MessagePayload):
    return await bale_sender_api.send_message(payload.phone_number, payload.message)

# --- BALE AUTH ENDPOINTS ---
@app.post("/api/bale/auth/request_code")
async def bale_request_code(payload: bale_auth.BaleRequestCode):
    return await bale_auth.request_code(payload.phone)

@app.post("/api/bale/auth/verify_code")
async def bale_verify_code(payload: bale_auth.BaleVerifyCode):
    return await bale_auth.verify_code(payload.phone, payload.code, payload.transaction_hash)

@app.post("/api/bale/auth/delete_session")
async def bale_delete_session():
    import glob, os, bale_sender_api
    bale_sender_api.bale_client = None
    files = glob.glob("/sessions/senders/bale/*_account.bale")
    deleted = 0
    for f in files:
        try:
            os.remove(f)
            deleted += 1
        except Exception:
            pass
    return {"status": "success", "deleted_files": deleted}
