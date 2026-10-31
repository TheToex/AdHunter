import asyncio
import json
import os
from aiobale2 import Client
from aiobale2.enums import ChatType

# متغیر سراسری برای وقفه زمانی بین ارسال هر پیام (به ثانیه)
# برای جلوگیری از شناخته شدن به عنوان اسپم (Anti-Spam)

import json
import os

def get_delay_between_messages():
    try:
        settings_path = os.path.join(os.path.dirname(__file__), 'sender_settings.json')
        if os.path.exists(settings_path):
            with open(settings_path, 'r', encoding='utf-8') as f:
                settings = json.load(f)
                if 'DELAY_BETWEEN_MESSAGES' in settings:
                    return float(settings['DELAY_BETWEEN_MESSAGES'])
    except Exception:
        pass
    return 15.0


async def main():
    print("🤖 Bale Group Message Sender Script (Self-bot) 🤖\n")

    # ۱. خواندن نام یا مسیر فایل JSON از کاربر در زمان اجرا
    json_path = input("Please enter the path to the JSON file containing numbers (e.g. data.json): ").strip()
    
    if not os.path.exists(json_path):
        print(f"❌ Error: File '{json_path}' not found.")
        return

    # ۲. خواندن متن پیام از فایل message.txt
    msg_path = "message.txt"
    if not os.path.exists(msg_path):
        print(f"❌ Error: File '{msg_path}' not found in the current directory. Please create this file and put the message text inside it.")
        return
        
    with open(msg_path, "r", encoding="utf-8") as f:
        message_text = f.read().strip()
        
    if not message_text:
        print("❌ Error: message.txt file is empty.")
        return

    # ۳. پردازش فایل JSON حجیم و استخراج شماره‌های معتبر
    import sys
    sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
    from phone_utils import normalize_iranian_mobile, format_phone_for_platform

    valid_phones = []
    seen = set()
    skipped_count = 0
    
    print(f"⏳ Processing file {json_path} ...")
    try:
        with open(json_path, "r", encoding="utf-8") as f:
            data = json.load(f)
            
            if isinstance(data, list):
                for item in data:
                    if not isinstance(item, dict):
                        continue
                        
                    raw_phone = item.get("phone")
                    norm = normalize_iranian_mobile(raw_phone)
                    if norm and norm not in seen:
                        seen.add(norm)
                        valid_phones.append(format_phone_for_platform(norm, 'bale'))
                    else:
                        skipped_count += 1
            else:
                print("❌ Error: Invalid JSON structure. Expected an array of objects.")
                return
    except json.JSONDecodeError:
        print("❌ Error: Unreadable JSON file. Please check its structure/format.")
        return
    except Exception as e:
        print(f"❌ Unexpected error while reading JSON file: {e}")
        return

    print(f"✅ Successfully extracted {len(valid_phones)} valid numbers.")
    if not valid_phones:
        print("No numbers found to send. Exiting program.")
        return

    # ۴. احراز هویت با اکانت بله
    # کتابخانه aiobale در صورتی که فایل سشن وجود نداشته باشد، به صورت خودکار
    # در ترمینال از شما شماره موبایل و کد تایید می‌خواهد تا لاگین انجام شود.
    print("\n⏳ Connecting to Bale servers...")
    client = Client(session_file="my_account.bale")
    
    # شروع سشن و اتصال
    # استفاده از run_in_background=True باعث می‌شود متد بعد از اتصال مسدود نشود
    # و اجازه دهد کدهای بعدی (حلقه ارسال پیام) اجرا شوند.
    await client.start(run_in_background=True)
    print("✅ Successfully connected to Bale account!\n")

    # ۵ & ۶. ارسال پیام به همراه مدیریت خطاها و Anti-Spam
    success_count = 0
    fail_count = 0
    
    for idx, phone in enumerate(valid_phones, start=1):
        try:
            print(f"[{idx}/{len(valid_phones)}] 🔎 Checking user with number {phone} ...")
            # جستجوی شماره در بله برای یافتن کاربر
            user = await client.search_contact(phone)
            
            if user:
                # اگر کاربر در بله عضو بود، پیام را ارسال می‌کنیم
                await client.send_message(
                    text=message_text,
                    chat_id=user.id,
                    chat_type=ChatType.PRIVATE
                )
                print(f"  └ 📤 Message sent successfully.")
                success_count += 1
            else:
                # اگر کاربری با این شماره در بله پیدا نشد
                print(f"  └ ⚠️ This number is not registered on Bale.")
                fail_count += 1
                
        except Exception as e:
            # مدیریت خطا: از کرش کردن برنامه در صورت بروز خطای غیرمنتظره جلوگیری می‌شود
            print(f"  └ ❌ Error sending message to {phone}: {e}")
            fail_count += 1
            
        finally:
            # ایجاد وقفه زمانی برای جلوگیری از اسپم شناخته شدن (Anti-Spam)
            # این وقفه حتی در صورت بروز خطا هم اعمال می‌شود تا از ریت‌لیمیت جلوگیری کند
            if idx < len(valid_phones):
                await asyncio.sleep(get_delay_between_messages())

    # گزارش نهایی
    print("\n" + "="*30)
    print("📊 Final Message Sending Report:")
    print(f"🔹 Total processed: {len(valid_phones)}")
    print(f"✅ Successful sends: {success_count}")
    print(f"❌ Failed sends (or not registered): {fail_count}")
    print("="*30)

    # قطع ارتباط و خروج
    if hasattr(client, "stop"):
        await client.stop()

if __name__ == "__main__":
    try:
        asyncio.run(main())
    except KeyboardInterrupt:
        print("\n🛑 Program stopped by user.")
