# ۱. معماری کلان سیستم (Architecture Overview)

سامانه **AdHunter** بر پایه الگوی معماری **میکروسرویسی (Microservices Architecture)** پیاده‌سازی شده است. هر بخش از سامانه وظیفه مستقلی داشته و در یک کانتینر مجزا در بستر Docker اجرا می‌شود. این جداسازی تضمین می‌کند که فرآیندهای سنگین مانند کاوش داده (Crawling) یا اتوماسیون مرورگر برای ارسال پیام (Selenium WhatsApp)، هیچ‌گونه تداخلی با پایداری پنل کاربری یا عملکرد دیتابیس ایجاد نکنند.

---

## 🏗 دیاگرام معماری کانتینرها و جریان ارتباطات

```mermaid
graph TD
    Client["مرورگر کاربر (Desktop / Mobile)"] -->|Port 5000: HTTP| Nginx["adhunter_nginx (Web Server & Reverse Proxy)"]

    subgraph "شبکه اختصاصی داکر (adhunter_net)"
        Nginx -->|FastCGI (Port 9000)| PHP["adhunter_php (PHP-FPM 8.x)"]
        
        PHP -->|PDO MySQL (Port 3306)| MySQL[("adhunter_mysql (MySQL 8.0)")]
        PHP -->|REST API Request| Crawler["adhunter_crawler (FastAPI - Python)"]
        PHP -->|REST API Request| Sender["adhunter_sender (FastAPI - Python)"]
        
        Crawler -->|ثبت مستقیم یا بازگشت داده| MySQL
        Crawler -.->|نوشتن لاگ‌های زنده| TasksVolume[("پوشه اشتراکی tasks/")]
        Sender -.->|نوشتن لاگ‌های زنده| TasksVolume
        PHP -.->|خواندن لاگ‌ها برای ترمینال زنده| TasksVolume
        
        Sender -->|ذخیره/بازیابی نشست‌ها| SessionsVolume[("پوشه اشتراکی sessions/")]
    end

    Crawler -->|درخواست HTTP / Scraping| DivarWeb["سرورهای دیوار (Divar.ir)"]
    Sender -->|اتوماسیون وب با Selenium Headless| WhatsAppWeb["واتساپ وب (web.whatsapp.com)"]
    Sender -->|ارتباط مستقیم API / Socket| RubikaServers["سرورهای پیام‌رسان روبیکا"]
    Sender -->|ارتباط پروتکل کلاینت (aiobale2)| BaleServers["سرورهای پیام‌رسان بله"]
```

---

## 📦 تشریح سرویس‌ها و کانتینرها

### ۱. کانتینر وب‌سرور (`adhunter_nginx`)
- **تصویر (Base Image):** بر پایه Alpine Linux سبک و بهینه.
- **پورت خارجی:** `5000:80` (پورت ۵۰۰۰ سرور به پورت ۸۰ کانتینر متصل است).
- **وظایف:**
  - دریافت کلیه ترافیک‌های HTTP از مرورگر کاربر.
  - ارائه دارایی‌های ایستا (Static Assets نظیر تصاویر SVG، فایل‌های CSS و کدهای جاوااسکریپت).
  - ارجاع درخواست‌های پویا (`.php`) از طریق پروتکل FastCGI به کانتینر `adhunter_php`.
  - اعمال هدرهای امنیتی، فشرده‌سازی Gzip و مدیریت حجم آپلود تا سقف ۱۲۸ مگابایت (`client_max_body_size 128M`).

### ۲. کانتینر بک‌اند پنل کاربری (`adhunter_php`)
- **تصویر (Base Image):** PHP 8.x-FPM به همراه اکستنشن‌های `pdo_mysql`، `curl`، `mbstring` و `zip`.
- **وظایف:**
  - پردازش منطق تجاری پنل وب (احراز هویت، کنترل سشن، عملیات بانک اطلاعاتی).
  - مدیریت داده‌های MySQL از طریق لایه انتزاعی PDO.
  - واسط ارتباطی میان پنل وب و میکروسرویس‌های پایتون (ارسال دستور اجرای کاوش یا کمپین پیام‌رسانی).
  - خروجی‌گیری زنده و استریم داده‌ها در قالب فایل‌های CSV استاندارد (دارای UTF-8 BOM جهت پشتیبانی کامل نرم‌افزار مایکروسافت اکسل) و JSON.
  - فرآیند ترکیب و پالایش بانک‌های اطلاعاتی (Deduplication).

### ۳. کانتینر پایگاه داده (`adhunter_mysql`)
- **تصویر (Base Image):** MySQL Community Server 8.0.
- **تنظیمات ذخیره‌سازی:** استفاده از Volume نام‌گذاری شده `mysql_data` جهت ماندگاری دائمی داده‌ها خارج از طول عمر کانتینر.
- **اطلاعات ذخیره شده:**
  - جدول کاربران سیستم (`users`) با گذرواژه‌های هش‌شده بر پایه الگوریتم ایمن Bcrypt.
  - جدول کاوش‌ها و بانک‌های اطلاعاتی (`crawls`) شامل اطلاعات پلتفرم، کلیدواژه، تعداد رکوردها و داده‌های کامل استخراج‌شده در ستون `data_json` به فرمت LONGTEXT.

### ۴. کانتینر کاوشگر هوشمند (`adhunter_crawler`)
- **تصویر (Base Image):** Python 3.10+ به همراه فریم‌ورک سریع FastAPI.
- **وظایف:**
  - میزبانی API ناهمگام جهت دریافت تسک‌های کاوش (`/api/crawl/start`).
  - اجرای تسک‌های استخراج در پس‌زمینه (Background Tasks) بدون مسدود کردن ترد اصلی.
  - ارتباط با وب‌سایت دیوار، ارسال درخواست‌های صفحه‌بندی شده، دور زدن محدودیت‌های ربات و استخراج متادیتا.
  - استخراج خودکار شماره تماس آگهی‌دهندگان با ارسال توکن و دریافت داده‌های امنیتی.
  - نوشتن لحظه‌ای لاگ‌های پیشرفت در دایرکتوری `tasks/` جهت نمایش در کنسول پنل کاربری.

### ۵. کانتینر ارسال پیام انبوه (`adhunter_sender`)
- **تصویر (Base Image):** Python 3.10+ به همراه Selenium WebDriver، مرورگر فایرفاکس بهینه‌شده، Geckodriver و کتابخانه‌های تخصصی پیام‌رسان‌ها (`aiobale2`، `blackboxprotobuf`).
- **وظایف:**
  - دریافت درخواست‌های ارسال پیام تکی و دسته‌ای (`/api/send_bulk/{platform}`).
  - اتوماسیون کامل واتساپ از طریق یک درایور فایرفاکس اشتراکی به صورت Headless در پس‌زمینه (Pre-warmed Shared Driver).
  - ارتباط با پیام‌رسان‌های ایرانی (روبیکا و بله) بر بستر پروتکل‌های امن کلاینت بدون نیاز به رابط گرافیکی مرورگر.
  - کنترل هوشمند تاخیر زمانی (Anti-Spam Delay Controller) برای جلوگیری از مسدودسازی شماره‌های ارسال‌کننده.
  - احراز هویت و ذخیره توکن‌ها/کوکی‌ها در پوشه `sessions/`.

---

## 🔄 جریان کلی داده (End-to-End Data Flow)

```mermaid
sequenceDiagram
    autonumber
    actor User as کاربر پنل وب
    participant Panel as پنل کاربری (JS + PHP)
    participant Crawler as موتور کاوشگر (Python)
    participant Divar as سرورهای دیوار
    participant DB as دیتابیس MySQL
    participant Sender as موتور ارسال پیام
    participant Messengers as پیام‌رسان‌ها (WA, Rubika, Bale)

    Note over User,Panel: مرحله اول: کاوش و جمع‌آوری داده
    User->>Panel: انتخاب شهر، موضوع و کلیک بر روی «شروع کاوش»
    Panel->>Crawler: فراخوانی REST API: POST /api/crawl/start
    Crawler-->>Panel: برگرداندن task_id جهت رهگیری
    Panel->>User: نمایش زنده ترمینال وضعیت اجرای تسک

    loop پیمایش صفحات و آگهی‌ها
        Crawler->>Divar: دریافت آگهی‌ها و جزییات تماس
        Divar-->>Crawler: بازگشت اطلاعات آگهی و شماره تماس
        Crawler->>Panel: آپدیت فایل لاگ tasks/{task_id}.log
    end

    Crawler->>DB: درج بسته کامل داده در جدول crawls
    Panel->>User: اطلاع‌رسانی موفقیت و اتمام کاوش

    Note over User,DB: مرحله دوم: مدیریت و پالایش بانک اطلاعاتی
    User->>Panel: انتخاب چند بانک و کلیک روی «ترکیب بانک‌ها»
    Panel->>DB: واکشی رکوردهای انتخاب شده
    Panel->>Panel: حذف داده‌ها و شماره‌های تکراری (Deduplication)
    Panel->>DB: ثبت بانک تجمیعی جدید با نام دلخواه

    Note over User,Messengers: مرحله سوم: ارسال پیام هدفمند
    User->>Panel: انتخاب بانک هدف، متن پیام، پلتفرم و تنظیم تاخیر
    Panel->>Sender: فراخوانی POST /api/send_bulk/{platform}
    Sender-->>Panel: شروع فرآیند در Background Task

    loop ارسال به شماره‌ها با رعایت Anti-Spam
        Sender->>Messengers: ارسال پیام اختصاصی به شماره هدف
        Messengers-->>Sender: تایید ارسال
        Sender->>Panel: ثبت لاگ موفقیت در فایل تسک
        Sender->>Sender: توقف بر اساس تاخیر مشخص شده (مثلاً ۱۵ ثانیه)
    end
    Sender->>Panel: پایان کمپین با آمار تفکیکی (موفق/ناموفق)
    Panel->>User: به‌روزرسانی زنده شمارنده‌ها در داشبورد
```

---

## 🛡 تدابیر ایزولاسیون و امنیت معماری

1. **شبکه ایزوله داخلی (`adhunter_net`):**
   - سرویس‌های دیتابیس MySQL و APIهای کاوش و ارسال پیام در شبکه خصوصی داکر قرار دارند و هیچ پورت عمومی به بیرون باز نکرده‌اند.
   - تنها مسیر ارتباطی دنیای خارج با سیستم، پورت وب‌سرور Nginx (پورت ۵۰۰۰) است.

2. **نشست‌های مشترک و مدیریت حافظه دیسک:**
   - پوشه `sessions/` به عنوان Shared Volume میان هاست و کانتینرها متصل شده است تا با خاموش یا روشن شدن کانتینرها، سشن‌های واتساپ و توکن‌های روبیکا و بله مفقود نشوند.
   - پوشه `tasks/` برای ثبت بلادرنگ استریم لاگ‌ها بین فرانت‌اند و بک‌اند به اشتراک گذاشته شده است.

