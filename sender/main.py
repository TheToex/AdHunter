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

@app.get("/")
def read_root():
    return {"status": "Sender API is running"}

import whatsapp_sender_api
import whatsapp_auth
from whatsapp_driver_manager import get_shared_whatsapp_driver
import asyncio

@app.on_event("startup")
async def startup_event():
    # Initialize driver in the background to speed up first session check
    asyncio.create_task(init_wa_driver())

async def init_wa_driver():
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
