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
def send_rubika(payload: MessagePayload, background_tasks: BackgroundTasks):
    # background_tasks.add_task(rubika.send, payload.phone_number, payload.message)
    return {"message": f"Rubika message queued for {payload.phone_number}"}

@app.post("/api/send/bale")
def send_bale(payload: MessagePayload, background_tasks: BackgroundTasks):
    # background_tasks.add_task(bale.send, payload.phone_number, payload.message)
    return {"message": f"Bale message queued for {payload.phone_number}"}



#@app.post("/api/bale/auth/request_code")

#@app.post("/api/bale/auth/verify_code")


# --- BALE AUTH ENDPOINTS ---
import bale_auth

@app.post("/api/bale/auth/request_code")
async def bale_request_code(payload: bale_auth.BaleRequestCode):
    return await bale_auth.request_code(payload.phone)

@app.post("/api/bale/auth/verify_code")
async def bale_verify_code(payload: bale_auth.BaleVerifyCode):
    return await bale_auth.verify_code(payload.phone, payload.code, payload.transaction_hash)
