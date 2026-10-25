# ۸. مرجع کامل رابط‌های برنامه‌نویسی (API Reference)

این سند مرجع کاملی از کلیه اندپوینت‌های REST API در دو بخش **پنل مدیریت تحت وب (PHP)** و **سرویس‌های پردازشی پایتون (FastAPI)** ارائه می‌دهد.

---

## 🔒 احراز هویت در APIهای پنل وب
کلیه اندپوینت‌های واقع در مسیر `/dashboard/api/` نیازمند سشن فعال کاربر واردشده (`$_SESSION['logged_in'] === true`) هستند. در صورت عدم احراز هویت، پاسخ با کد خطای `401 Unauthorized` برگردانده می‌شود.

---

## 📁 بخش اول: APIهای مدیریت بانک‌های اطلاعاتی (`api/crawls.php`)

### ۱. دریافت لیست بانک‌های اطلاعاتی
- **مسیر:** `GET /dashboard/api/crawls.php?action=list`
- **پاسخ موفق (200 OK):**
```json
{
  "status": "success",
  "data": [
    {
      "id": 1,
      "platform": "دیوار",
      "topic": "لپ‌تاپ استوک تهران",
      "item_count": 26,
      "created_at": "2026-10-15 12:30:22"
    }
  ]
}
```

---

### ۲. بارگزاری بانک اطلاعاتی جدید (Import)
- **مسیر:** `POST /dashboard/api/crawls.php?action=import`
- **فرمت ارسال:** `multipart/form-data` یا `application/json`
- **پارامترها:**
  - `json_file` (File): فایل JSON استخراج‌شده.
  - `topic` (String - اختیاری): عنوان دلخواه بانک اطلاعاتی.
  - `platform` (String - اختیاری): نام پلتفرم مرجع (پیش‌فرض: `سفارشی`).
- **پاسخ موفق (200 OK):**
```json
{
  "status": "success",
  "message": "بانک اطلاعاتی «لپ‌تاپ استوک تهران» با تعداد ۲۶ رکورد با موفقیت بارگزاری شد.",
  "id": "45",
  "topic": "لپ‌تاپ استوک تهران",
  "item_count": 26,
  "platform": "دیوار"
}
```

---

### ۳. ترکیب و تجمیع بانک‌ها با حذف تکراری‌ها (Merge)
- **مسیر:** `POST /dashboard/api/crawls.php?action=merge`
- **فرمت ارسال:** `application/json`
- **بدنه درخواست (Request Body):**
```json
{
  "ids": [45, 46],
  "new_topic": "بانک تجمیعی لپ‌تاپ و قطعات",
  "remove_duplicates": true,
  "platform": "ترکیبی"
}
```
- **پاسخ موفق (200 OK):**
```json
{
  "status": "success",
  "message": "بانک اطلاعاتی جدید «بانک تجمیعی لپ‌تاپ و قطعات» با مجموع ۵۰ رکورد با موفقیت ایجاد شد.",
  "id": "47",
  "topic": "بانک تجمیعی لپ‌تاپ و قطعات",
  "item_count": 50,
  "duplicates_removed": 3
}
```

---

### ۴. دانلود داده‌های بانک (Download Export)
- **مسیر:** `GET /dashboard/api/crawls.php?action=download&id={ID}&format={FORMAT}`
- **پارامترها:**
  - `id`: شناسه بانک در جدول `crawls`.
  - `format`: فرمت مورد نظر (`json` یا `csv`).
- **خروجی:** استریم مستقیم فایل همراه با هدر `Content-Disposition: attachment`. در خروجی CSV بایت‌های BOM استاندارد `\xEF\xBB\xBF` برای سازگاری کامل با اکسل فارسی ارسال می‌شود.

---

### ۵. حذف بانک اطلاعاتی
- **مسیر:** `POST /dashboard/api/crawls.php?action=delete`
- **بدنه درخواست:** `{"id": 45}`
- **پاسخ:** `{"status": "success"}`

---

## ⚙️ بخش دوم: APIهای مدیریت تسک‌ها و مانیتورینگ

### ۱. دریافت لاگ زنده کاوشگر
- **مسیر:** `GET /dashboard/api/crawler_log.php?task_id={TASK_ID}`
- **پاسخ:** رشته متنی حاوی خطوط جدید لاگ تسک جهت استریم در ترمینال.

### ۲. استعلام تسک‌های در حال اجرا
- **مسیر:** `GET /dashboard/api/active_tasks.php`
- **پاسخ:** لیست تسک‌های جاری کاوش و ارسال پیام.

### ۳. توقف دستی یک تسک
- **مسیر:** `POST /dashboard/api/stop_task.php`
- **بدنه درخواست:** `{"task_id": "uuid-..."}`

---

## 🐍 بخش سوم: میکروسرویس کاوشگر (`adhunter_crawler`)

این وب‌سرویس در پورت داخلی `8000` کانتینر کاوشگر در شبکه داکر اجرا می‌شود.

### ۱. شروع تسک کاوش (Start Crawl)
- **مسیر:** `POST /api/crawl/start`
- **بدنه درخواست (JSON):**
```json
{
  "platform": "divar | sheypoor",
  "keyword": "خودرو سواری",
  "city_id": 1,
  "city_name": "تهران",
  "max_pages": 3,
  "task_id": "اختیاری - در صورت خالی بودن UUID تولید می‌شود"
}
```
- **پاسخ موفق:**
```json
{
  "message": "Started",
  "task_id": "c7a8b309-1234-4567-89ab-cdef01234567"
}
```

---

## 📬 بخش چهارم: میکروسرویس ارسال پیام (`adhunter_sender`)

این وب‌سرویس در پورت داخلی `8001` کانتینر ارسال پیام اجرا می‌شود.

### ۱. اجرای ارسال پیام انبوه (Bulk Send)
- **مسیر:** `POST /api/send_bulk/{platform}`
- **مقادیر پلتفرم:** `whatsapp` ، `rubika` یا `bale`
- **بدنه درخواست (JSON):**
```json
{
  "phone_numbers": ["09121111111", "09122222222"],
  "message": "سلام وقت بخیر، آگهی شما را در دیوار مشاهده کردم...",
  "task_id": "sender-task-123",
  "delay": 15
}
```
- **پاسخ موفق:**
```json
{
  "message": "Started bulk sending",
  "task_id": "sender-task-123"
}
```

---

### ۲. اندپوینت‌های احراز هویت پیام‌رسان‌ها (Authentication)

#### واتساپ (WhatsApp)
- `POST /api/whatsapp/auth/request_code`: درخواست کد ۸ رقمی جفت‌سازی با ارسال شماره تلفن.
- `GET /api/whatsapp/auth/status`: بررسی وضعیت لاگین و بازیابی QR Code در صورت عدم لاگین.
- `GET /api/whatsapp/auth/check_session`: بررسی زنده برقراری ارتباط وب‌کلاینت.
- `GET /api/whatsapp/auth/logout`: خروج از نشست واتساپ.

#### روبیکا (Rubika)
- `POST /api/rubika/auth/request_code`: دریافت شماره تلفن و ارسال درخواست پیامک کد تایید (`phone`).
- `POST /api/rubika/auth/verify_code`: تایید کد یکبارمصرف (`phone`, `code`, `transaction_hash`).

#### بله (Bale)
- `POST /api/bale/auth/request_code`: ارسال شماره تلفن و درخواست کد پیامکی ورود.
- `POST /api/bale/auth/verify_code`: تایید کد و تولید توکن نشست کلاینت `aiobale2`.

