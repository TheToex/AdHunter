import asyncio
from pydantic import BaseModel
from aiobale2 import Client
from aiobale2.enums import SendCodeType

class BaleRequestCode(BaseModel):
    phone: str

class BaleVerifyCode(BaseModel):
    phone: str
    code: str
    transaction_hash: str

async def request_code(phone: str):
    phone_int = int(phone.lstrip('0'))
    if phone.startswith("0"):
        phone_int = int("98" + phone[1:])
    elif phone.startswith("+"):
        phone_int = int(phone[1:])
    else:
        phone_int = int(phone)

    client = Client(session_file=f"/sessions/senders/bale/{phone_int}_account.bale")
    try:
        response = await client.start_phone_auth(phone_number=phone_int, code_type=SendCodeType.SMS)
        if hasattr(response, 'transaction_hash'):
            return {"status": "success", "transaction_hash": response.transaction_hash}
        else:
            return {"status": "error", "message": "ارسال کد با خطا مواجه شد"}
    except Exception as e:
        return {"status": "error", "message": str(e)}

async def verify_code(phone: str, code: str, transaction_hash: str):
    phone_int = int(phone.lstrip('0'))
    if phone.startswith("0"):
        phone_int = int("98" + phone[1:])
    elif phone.startswith("+"):
        phone_int = int(phone[1:])
    else:
        phone_int = int(phone)
        
    session_path = f"/sessions/senders/bale/{phone_int}_account.bale"
    client = Client(session_file=session_path)
    try:
        response = await client.validate_code(code=code, transaction_hash=transaction_hash)
        if hasattr(response, 'user'):
            try:
                import os
                os.chmod(session_path, 0o666)
            except Exception:
                pass
            return {"status": "success", "session": f"{phone_int}_account.bale"}
        else:
            return {"status": "error", "message": "کد نامعتبر است"}
    except Exception as e:
        return {"status": "error", "message": str(e)}
