import os
import glob
from aiobale2 import Client
from aiobale2.enums import ChatType
from fastapi import HTTPException
import re
import json
import asyncio

def get_delay_between_messages():
    try:
        settings_path = os.path.join(os.path.dirname(__file__), 'Bale_Sender', 'sender_settings.json')
        if os.path.exists(settings_path):
            with open(settings_path, 'r', encoding='utf-8') as f:
                settings = json.load(f)
                if 'DELAY_BETWEEN_MESSAGES' in settings:
                    return float(settings['DELAY_BETWEEN_MESSAGES'])
    except Exception:
        pass
    return 15.0

bale_client = None

async def get_bale_client():
    global bale_client
    if bale_client is not None:
        return bale_client
    
    base_dir = os.path.join(os.path.dirname(__file__), 'Bale_Sender')
    session_files = glob.glob(os.path.join(base_dir, '*_account.bale'))
    if not session_files:
        raise HTTPException(status_code=400, detail="نشست بله یافت نشد.")
    
    session_path = session_files[0]
    
    client = Client(session_file=session_path)
    await client.start(run_in_background=True)
    bale_client = client
    return bale_client

async def send_message(phone_number: str, message_text: str):
    client = await get_bale_client()
    
    phone_str = str(phone_number).strip().lower()
    phone_digits = re.sub(r'\D', '', phone_str)
    
    if phone_digits.startswith("09") and len(phone_digits) == 11:
        phone_formatted = "+98" + phone_digits[1:]
    elif phone_digits.startswith("989") and len(phone_digits) == 12:
        phone_formatted = "+" + phone_digits
    elif phone_digits.startswith("9") and len(phone_digits) == 10:
        phone_formatted = "+98" + phone_digits
    else:
        raise HTTPException(status_code=400, detail="فرمت شماره نامعتبر است.")
        
    user = await client.search_contact(phone_formatted)
    if not user:
        raise HTTPException(status_code=404, detail="شماره در بله عضو نیست.")
        
    try:
        await client.send_message(
            text=message_text,
            chat_id=user.id,
            chat_type=ChatType.PRIVATE
        )
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))
        
    return {"status": "success", "message": "ارسال با موفقیت انجام شد."}
