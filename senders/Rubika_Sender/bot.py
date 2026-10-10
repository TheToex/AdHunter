import asyncio
import json
import os
from rubpy import Client

# متغیر سراسری برای وقفه زمانی بین ارسال هر پیام (به ثانیه)
# برای جلوگیری از شناخته شدن به عنوان اسپم (Anti-Spam)
DELAY_BETWEEN_MESSAGES = 15

async def main():
    print("🤖 Rubika Message Sender Script (Self-bot) 🤖\n")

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
    valid_phones = []
    # مقادیری که باید نادیده گرفته شوند
    invalid_keywords = {"hidden", "none", "", "null", "undefined"}
    
    print(f"⏳ Processing file {json_path} ...")
    try:
        with open(json_path, "r", encoding="utf-8") as f:
            # اگر فایل واقعاً خیلی حجیم است (چند گیگابایت)، می‌توان از کتابخانه‌هایی مثل ijson استفاده کرد
            # اما برای فایل‌های در حد چند صد مگابایت، json.load با حافظه امروزی مشکلی ندارد.
            data = json.load(f)
            
            # بررسی می‌کنیم که حتماً ساختار آرایه‌ای (لیست) باشد
            if isinstance(data, list):
                for item in data:
                    if not isinstance(item, dict):
                        continue
                        
                    phone = item.get("phone")
                    
                    if phone is not None:
                        # تبدیل به استرینگ، حذف فاصله‌های اضافی و کوچک کردن حروف برای مقایسه بهتر
                        phone_str = str(phone).strip().lower()
                        
                        if phone_str in invalid_keywords:
                            continue
                            
                        # استخراج فقط اعداد (حذف + و خط تیره و غیره)
                        import re
                        phone_digits = re.sub(r'\D', '', phone_str)
                        
                        if not phone_digits:
                            continue
                            
                        # بررسی و اصلاح شماره‌های موبایل ایران
                        if phone_digits.startswith("09") and len(phone_digits) == 11:
                            # تبدیل 09... به +989...
                            phone_formatted = "+98" + phone_digits[1:]
                        elif phone_digits.startswith("989") and len(phone_digits) == 12:
                            # اضافه کردن + به 989...
                            phone_formatted = "+" + phone_digits
                        elif phone_digits.startswith("9") and len(phone_digits) == 10:
                            # تبدیل 912... به +98912...
                            phone_formatted = "+98" + phone_digits
                        else:
                            # رد کردن شماره‌های ثابت (مثل 021) یا شماره‌های غیرمعتبر
                            continue
                            
                        valid_phones.append(phone_formatted)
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

    # ۴. احراز هویت با اکانت روبیکا
    # کتابخانه rubpy در صورتی که فایل سشن وجود نداشته باشد، به صورت خودکار
    # در ترمینال از شما شماره موبایل و کد تایید می‌خواهد تا لاگین انجام شود.
    print("\n⏳ Connecting to Rubika servers...")
    client = Client(name="my_account_rubika")
    
    # شروع سشن و اتصال
    await client.start()
    print("✅ Successfully connected to Rubika account!\n")

    # ۵ & ۶. ارسال پیام به همراه مدیریت خطاها و Anti-Spam
    success_count = 0
    fail_count = 0
    
    for idx, phone in enumerate(valid_phones, start=1):
        try:
            print(f"[{idx}/{len(valid_phones)}] 🔎 Checking user with number {phone} ...")
            # جستجو و افزودن شماره در روبیکا برای یافتن کاربر
            # در روبیکا برای ارسال پیام به شماره تلفن ابتدا باید مخاطب را اضافه کنیم (یا پیدا کنیم)
            contact = await client.add_address_book(first_name="User", last_name="", phone=phone)
            
            # در خروجی rubpy اگر کاربر در روبیکا عضو باشد معمولاً مشخصات او برمی‌گردد
            if contact and hasattr(contact, 'user') and contact.user:
                user_guid = contact.user.user_guid
                # پیام را ارسال می‌کنیم
                await client.send_message(
                    object_guid=user_guid,
                    text=message_text
                )
                print(f"  └ 📤 Message sent successfully.")
                success_count += 1
            else:
                # اگر کاربری با این شماره در روبیکا پیدا نشد
                print(f"  └ ⚠️ This number is not registered on Rubika.")
                fail_count += 1
                
        except Exception as e:
            # مدیریت خطا: از کرش کردن برنامه در صورت بروز خطای غیرمنتظره جلوگیری می‌شود
            print(f"  └ ❌ Error sending message to {phone}: {e}")
            fail_count += 1
            
        finally:
            # ایجاد وقفه زمانی برای جلوگیری از اسپم شناخته شدن (Anti-Spam)
            # این وقفه حتی در صورت بروز خطا هم اعمال می‌شود تا از ریت‌لیمیت جلوگیری کند
            if idx < len(valid_phones):
                await asyncio.sleep(DELAY_BETWEEN_MESSAGES)

    # گزارش نهایی
    print("\n" + "="*30)
    print("📊 Final Message Sending Report:")
    print(f"🔹 Total processed: {len(valid_phones)}")
    print(f"✅ Successful sends: {success_count}")
    print(f"❌ Failed sends (or not registered): {fail_count}")
    print("="*30)

    # قطع ارتباط و خروج
    if hasattr(client, "disconnect"):
        await client.disconnect()

if __name__ == "__main__":
    try:
        asyncio.run(main())
    except KeyboardInterrupt:
        print("\n🛑 Program stopped by user.")
