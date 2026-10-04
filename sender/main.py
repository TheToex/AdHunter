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

@app.post("/api/send/whatsapp")
def send_whatsapp(payload: MessagePayload, background_tasks: BackgroundTasks):
    # اجرای ارسال پیام در بک‌گراند
    # background_tasks.add_task(whatsapp.send, payload.phone_number, payload.message)
    return {"message": f"WhatsApp message queued for {payload.phone_number}"}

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
