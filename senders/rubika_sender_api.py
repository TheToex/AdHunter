import os
import glob
from rubpy import Client
from fastapi import HTTPException
import re
from rubpy.crypto import Crypto
from Crypto.Signature import pkcs1_15
from Crypto.PublicKey import RSA

rubika_client = None

async def get_rubika_client():
    global rubika_client
    if rubika_client is not None:
        return rubika_client
    
    base_dir = os.path.join(os.path.dirname(__file__), 'Rubika_Sender')
    session_files = glob.glob(os.path.join(base_dir, '*_account.rp'))
    if not session_files:
        raise HTTPException(status_code=400, detail="نشست روبیکا یافت نشد.")
    
    # name should be without .rp
    session_path = session_files[0]
    session_name = session_path[:-3] # remove .rp
    
    client = Client(name=session_name)
    await client.connect()
    
    if client.auth is not None and client.private_key is not None:
        client.decode_auth = Crypto.decode_auth(client.auth)
        client.key = Crypto.passphrase(client.auth)
        client.import_key = pkcs1_15.new(RSA.import_key(client.private_key.encode()))
    else:
        raise HTTPException(status_code=401, detail="نشست روبیکا نامعتبر است.")
        
    rubika_client = client
    return rubika_client

async def send_message(phone_number: str, message_text: str):
    client = await get_rubika_client()
    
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
        
    try:
        contact = await client.add_address_book(first_name="User", last_name="", phone=phone_formatted)
        
        if contact and hasattr(contact, 'user') and contact.user:
            user_guid = contact.user.user_guid
            await client.send_message(
                object_guid=user_guid,
                text=message_text
            )
        else:
            raise HTTPException(status_code=404, detail="شماره در روبیکا عضو نیست.")
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))
        
    return {"status": "success", "message": "ارسال با موفقیت انجام شد."}
