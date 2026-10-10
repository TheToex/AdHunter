import asyncio
from pydantic import BaseModel
from rubpy import Client
from rubpy.crypto import Crypto
from Crypto.Signature import pkcs1_15
from Crypto.PublicKey import RSA
import re

rubika_auth_sessions = {}

class RubikaRequestCode(BaseModel):
    phone: str

class RubikaVerifyCode(BaseModel):
    phone: str
    code: str
    transaction_hash: str

async def request_code(phone: str):
    phone_digits = re.sub(r'\D', '', phone)
    if phone_digits.startswith("09"):
        phone_formatted = "98" + phone_digits[1:]
    elif phone_digits.startswith("989"):
        phone_formatted = phone_digits
    else:
        return {"status": "error", "message": "فرمت شماره نامعتبر است"}
        
    client = Client(name=f"/sessions/senders/rubika/{phone_formatted}_account")
    await client.connect()
    try:
        result = await client.send_code(phone_number=phone_formatted, send_type='SMS')
        if getattr(result, "status", None) == "SendPassKey":
             await client.disconnect()
             return {"status": "error", "message": "این اکانت دارای رمز دو مرحله‌ای است که فعلاً پشتیبانی نمی‌شود."}
             
        public_key, private_key = Crypto.create_keys()
        
        session_hash = result.phone_code_hash
        rubika_auth_sessions[session_hash] = {
            "phone": phone_formatted,
            "public_key": public_key,
            "private_key": private_key,
            "phone_code_hash": session_hash
        }
        
        await client.disconnect()
        return {"status": "success", "transaction_hash": session_hash}
    except Exception as e:
        await client.disconnect()
        return {"status": "error", "message": str(e)}

async def verify_code(phone: str, code: str, transaction_hash: str):
    if transaction_hash not in rubika_auth_sessions:
        return {"status": "error", "message": "نشست نامعتبر یا منقضی شده است. لطفا مجددا تلاش کنید."}
        
    session_data = rubika_auth_sessions[transaction_hash]
    phone_formatted = session_data["phone"]
    
    client = Client(name=f"/sessions/senders/rubika/{phone_formatted}_account")
    await client.connect()
    
    try:
        result = await client.sign_in(
            phone_code=code,
            phone_number=phone_formatted,
            phone_code_hash=session_data["phone_code_hash"],
            public_key=session_data["public_key"]
        )
        
        if getattr(result, "status", None) == 'OK':
            result.auth = Crypto.decrypt_RSA_OAEP(session_data["private_key"], result.auth)
            client.key = Crypto.passphrase(result.auth)
            client.auth = result.auth
            client.decode_auth = Crypto.decode_auth(client.auth)
            client.import_key = pkcs1_15.new(RSA.import_key(session_data["private_key"].encode())) if session_data["private_key"] is not None else None
            
            client.session.insert(
                auth=client.auth,
                guid=result.user.user_guid,
                user_agent=client.user_agent,
                phone_number=result.user.phone,
                private_key=session_data["private_key"]
            )
            
            await client.register_device(device_model=client.name)
            await client.disconnect()
            
            del rubika_auth_sessions[transaction_hash]
            return {"status": "success", "session": f"{phone_formatted}_account.rp"}
        else:
            await client.disconnect()
            return {"status": "error", "message": "کد نامعتبر است یا خطایی رخ داد."}
    except Exception as e:
        await client.disconnect()
        return {"status": "error", "message": str(e)}
