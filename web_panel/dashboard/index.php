<?php
require_once __DIR__ . '/../session_init.php';
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: /login.php");
    exit();
}
?>
<!DOCTYPE html>

<html dir="rtl" lang="fa">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
<title>Simorix AdHunter</title>
<link href="assets/style.css?v=1791615412" rel="stylesheet"/>
<!-- Icons -->
<link href="assets/vendor/css/phosphor-regular.css" rel="stylesheet"/>
<link href="assets/vendor/css/phosphor-fill.css" rel="stylesheet"/>
<!-- Charts -->
<script src="assets/vendor/js/apexcharts.min.js"></script>
<script>
    // Prevent Flash of Unstyled Content (FOUC) on reload
    (function() {
      const activeView = localStorage.getItem('activeView');
      const activeCrawlerTab = localStorage.getItem('activeCrawlerTab');
      const activeSettingsTab = localStorage.getItem('activeSettingsTab');
      
      let css = '';
      
      // Main Views FOUC fix
      if (activeView && activeView !== 'view-dashboard') {
        css += `
          #view-dashboard { display: none !important; }
          #${activeView} { display: flex !important; }
          .sidebar .nav-item { background: transparent !important; box-shadow: none !important; color: var(--text-muted) !important; }
          .sidebar [onclick*="${activeView}"] { background: var(--accent-glow) !important; color: white !important; box-shadow: 0 0 15px var(--accent-glow) !important; }
        `;
      }
      
      // Crawler Sub-tabs FOUC fix (default is tab-new-crawl)
      if (activeCrawlerTab && activeCrawlerTab !== 'new-crawl') {
        css += `
          #tab-new-crawl { display: none !important; }
          #tab-${activeCrawlerTab} { display: block !important; }
          #view-crawler .inner-nav-item { background: transparent !important; color: white !important; border-color: rgba(255,255,255,0.1) !important; }
          #nav-${activeCrawlerTab} { background: rgba(0, 240, 255, 0.1) !important; border-color: var(--accent) !important; color: var(--accent) !important; }
        `;
      }
      
      // Settings Sub-tabs FOUC fix (default is sessions)
      if (activeSettingsTab && activeSettingsTab !== 'sessions') {
        css += `
          #settings-tab-sessions { display: none !important; }
          #settings-tab-${activeSettingsTab === 'crawler-config' ? 'crawler' : activeSettingsTab} { display: block !important; }
          #view-settings .inner-nav-item { background: transparent !important; color: white !important; border-color: rgba(255,255,255,0.1) !important; }
          #nav-settings-${activeSettingsTab} { background: rgba(0, 240, 255, 0.1) !important; border-color: var(--accent) !important; color: var(--accent) !important; }
        `;
      }
      
      if (css) {
        document.write(`<style id="fouc-fix">${css}</style>`);
      }
    })();
  </script>
</head>
<body>
<!-- Sidebar -->
<aside class="sidebar" onselectstart="return false;">
<div class="logo">
<img alt="Logo" height="45" src="assets/logo.svg" width="45"/>
<span class="logo-text">AdHunter</span>
</div>
<div class="nav-item active" onclick="switchView('view-dashboard', this)"><i class="ph ph-house"></i> <span class="nav-text">داشبورد</span></div>
<div class="nav-item" onclick="switchView('view-crawler', this)"><i class="ph ph-magnifying-glass"></i> <span class="nav-text">کاوش</span></div>
<div class="nav-item" onclick="switchView('view-sender', this)"><i class="ph ph-paper-plane-right"></i> <span class="nav-text">ارسال پیام</span></div>
<div class="nav-item" onclick="switchView('view-database', this)"><i class="ph ph-database"></i> <span class="nav-text">بانک اطلاعاتی</span></div>
<div class="sidebar-spacer" style="flex: 1;"></div>
<div class="nav-item" onclick="switchView('view-settings', this)"><i class="ph ph-gear"></i> <span class="nav-text">تنظیمات</span></div>
</aside>
<!-- Main Content -->
<main class="main-content">
<!-- Top Bar -->
<header class="top-bar" style="display: grid; grid-template-columns: 1fr auto 1fr; align-items: center;">
<!-- Empty space to keep grid balanced -->
<div class="icon-btn mobile-menu-btn" onclick="toggleMobileSidebar()" style="display: none;"><i class="ph ph-list" style="font-size: 24px; color: var(--text-main);"></i></div><div class="desktop-empty-space" style="display: block;"></div>
<!-- Center -->
<div class="search-bar" style="min-width: 350px; position: relative; overflow: visible;">
<i class="ph ph-magnifying-glass"></i>
<input autocomplete="off" id="global-search" onfocus="handleGlobalSearch()" oninput="handleGlobalSearch()" placeholder="جستجو..." type="text"/>
<!-- Search Suggestions Dropdown -->
<div class="dropdown-menu" id="search-suggestions" style="display: flex; position: absolute; top: 120%; left: 0; right: 0; background: rgba(18, 23, 33, 0.95); border: 1px solid var(--card-border); border-radius: 12px; max-height: 300px; overflow-y: auto; flex-direction: column; box-shadow: 0 10px 30px rgba(0,0,0,0.5); backdrop-filter: blur(10px); z-index: 1000; padding: 5px;">
</div>
</div>
<!-- Left (Actions) -->
<div class="top-actions" style="justify-content: flex-end;">
<div id="notif-dropdown-container" style="position: relative;">
<div class="icon-btn" onclick="toggleNotifMenu()" style="position: relative;">
<i class="ph ph-bell"></i>
<span id="notif-badge" style="display: none; position: absolute; top: 0; right: 0; background: #ff4d4f; color: white; font-size: 10px; font-weight: bold; border-radius: 50%; width: 15px; height: 15px; align-items: center; justify-content: center; transform: translate(20%, -20%);">0</span>
</div>
<div class="dropdown-menu" id="notif-menu" style="display: flex; position: absolute; left: 0; top: 120%; background: rgba(18, 23, 33, 0.95); border: 1px solid var(--card-border); border-radius: 12px; width: 320px; max-height: 350px; padding: 0; box-shadow: 0 10px 30px rgba(0,0,0,0.5); z-index: 100; flex-direction: column; backdrop-filter: blur(10px); overflow: hidden;">
<div style="padding: 12px 15px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.2);">
<span style="font-size: 13px; font-weight: bold; color: white;">اعلانات</span>
<span onclick="clearAllNotifs()" style="font-size: 11px; color: var(--accent); cursor: pointer;">پاکسازی همه</span>
</div>
<div id="notif-list" style="overflow-y: auto; max-height: 300px; padding: 10px; display: flex; flex-direction: column; gap: 8px;">
<div id="empty-notif" style="color: var(--text-muted); font-size: 12px; text-align: center; padding: 20px 0;">هیچ اعلانی ندارید</div>
</div>
</div>
</div>
<div id="profile-dropdown-container" style="position: relative;">
<div class="icon-btn" onclick="toggleProfileMenu()"><i class="ph ph-user"></i></div>
<div class="dropdown-menu" id="profile-menu" style="position: absolute; left: 0; top: 120%; background: rgba(18, 23, 33, 0.95); border: 1px solid var(--card-border); border-radius: 12px; width: 200px; padding: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); z-index: 100; flex-direction: column; gap: 5px; backdrop-filter: blur(10px);">
<div class="profile-menu-item" onclick="alert('اشتراک شما: فعال (نسخه پایه)')">
<i class="ph ph-crown" style="font-size: 16px;"></i> وضعیت اشتراک
            </div>
<div class="profile-menu-item" onclick="openPasswordModal()">
<i class="ph ph-key" style="font-size: 16px;"></i> تغییر رمز عبور
            </div>
<div class="profile-menu-item" onclick="window.open('https://t.me/Simorix_Support', '_blank')">
<i class="ph ph-headset" style="font-size: 16px;"></i> پشتیبانی
            </div>
<div style="height: 1px; background: rgba(255,255,255,0.1); margin: 5px 0;"></div>
<div class="profile-menu-item" onclick="window.location.href='/logout.php'" style="color: #ff4d4f;">
<i class="ph ph-sign-out" style="font-size: 16px;"></i> خروج از حساب
            </div>
</div>
</div>
</div>
</header>
<!-- Dashboard Grid -->
<div class="page-view active" id="view-dashboard" style="overflow-y: auto; padding-right: 5px; padding-left: 15px;">
<!-- Stats Row -->
<div class="dashboard-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 25px;">
<div class="card" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 25px; text-align: center;">
<div style="background: rgba(0, 240, 255, 0.1); width: 55px; height: 55px; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: var(--accent); margin-bottom: 15px;">
<i class="ph ph-database" style="font-size: 28px;"></i>
</div>
<div>
<div style="color: var(--text-muted); font-size: 13px; margin-bottom: 8px;">کل آگهی‌های کاوش شده</div>
<div id="stat-total-ads" style="font-size: 24px; font-weight: bold; color: white; font-family: sans-serif;">0</div>
</div>
</div>
<div class="card" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 25px; text-align: center;">
<div style="background: rgba(74, 222, 128, 0.1); width: 55px; height: 55px; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: #4ade80; margin-bottom: 15px;">
<i class="ph ph-phone" style="font-size: 28px;"></i>
</div>
<div>
<div style="color: var(--text-muted); font-size: 13px; margin-bottom: 8px;">شماره‌های استخراج شده</div>
<div id="stat-total-phones" style="font-size: 24px; font-weight: bold; color: white; font-family: sans-serif;">0</div>
</div>
</div>
<div class="card" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 25px; text-align: center;">
<div style="background: rgba(168, 85, 247, 0.1); width: 55px; height: 55px; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: #a855f7; margin-bottom: 15px;">
<i class="ph ph-activity" style="font-size: 28px;"></i>
</div>
<div>
<div style="color: var(--text-muted); font-size: 13px; margin-bottom: 8px;">تسک‌های فعال پس‌زمینه</div>
<div id="stat-active-tasks" style="font-size: 24px; font-weight: bold; color: white; font-family: sans-serif;">0</div>
</div>
</div>
<div class="card" id="stat-token-card" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 25px; text-align: center; border-color: rgba(74, 222, 128, 0.3); box-shadow: 0 0 20px rgba(74, 222, 128, 0.05); cursor: pointer;" onclick="switchView('view-settings', document.querySelector('.sidebar [onclick*=\'view-settings\']')); switchSettingsTab('sessions');" title="مشاهده و مدیریت نشست‌ها">
<div id="stat-token-icon-bg" style="background: rgba(74, 222, 128, 0.1); width: 55px; height: 55px; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: #4ade80; margin-bottom: 15px;">
<i class="ph ph-shield-check" id="stat-token-icon" style="font-size: 28px;"></i>
</div>
<div>
<div style="color: var(--text-muted); font-size: 13px; margin-bottom: 8px;">وضعیت نشست‌ها</div>
<div id="stat-token-text" style="font-size: 15px; font-weight: bold; color: #4ade80;">در حال بررسی...</div>
</div>
</div>
</div>
<!-- Middle Row (Chart & Quick Actions) -->
<div style="display: grid; grid-template-columns: 2.5fr 1fr; gap: 20px; margin-bottom: 25px;">
<!-- Chart -->
<div class="card chart-card" style="padding: 15px 20px;">
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
<div style="font-weight: bold; font-size: 16px; color: white;">نمودار فعالیت (داده‌های جمع‌آوری شده)</div>
</div>
<div id="dashboard-activity-chart" style="height: 250px; width: 100%;"></div>
</div>
<!-- Quick Actions -->
<div class="card quick-actions-card" style="padding: 25px; display: flex; flex-direction: column;">
<div style="font-weight: bold; font-size: 16px; color: white; margin-bottom: 25px;">عملیات سریع</div>
<button class="glow-btn" onclick="dashboardGotoNewCrawl()" style="margin-bottom: 15px; width: 100%; padding: 15px; display: flex; align-items: center; justify-content: center; gap: 10px; font-size: 14px;">
<i class="ph ph-magnifying-glass-plus" style="font-size: 20px;"></i> اجرای کاوش جدید
          </button>
<button class="glow-btn purple" onclick="switchView('view-sender', document.querySelectorAll('.sidebar .nav-item')[2])" style="margin-bottom: 15px; width: 100%; padding: 15px; display: flex; align-items: center; justify-content: center; gap: 10px; font-size: 14px;">
<i class="ph ph-paper-plane-tilt" style="font-size: 20px;"></i> اجرای کمپین ارسال پیام
          </button>
<button class="glow-btn outline" onclick="dashboardGotoSessions()" style="margin-bottom: auto; width: 100%; padding: 15px; display: flex; align-items: center; justify-content: center; gap: 10px; font-size: 14px;">
<i class="ph ph-key" style="font-size: 20px;"></i> مدیریت نشست‌ها
          </button>
<div style="background: rgba(255,255,255,0.02); border-radius: 12px; padding: 15px; text-align: center; border: 1px dashed rgba(255,255,255,0.1); margin-top: 15px;">
<div style="font-size: 12px; color: var(--text-muted); line-height: 1.6;">نسخه پنل: <span style="color: white; font-weight: bold;">AdHunter v1.0</span><br/>وضعیت سرور: <span style="color: #4ade80; font-weight: bold;">آنلاین</span></div>
</div>
</div>
</div>
<!-- Bottom Row: Recent History -->
<div class="card" style="padding: 15px 20px;">
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
<div style="font-weight: bold; font-size: 16px; color: white;">تاریخچه اخیر کاوش‌ها</div>
<div onclick="switchView('view-crawler', document.querySelectorAll('.sidebar .nav-item')[1]); switchCrawlerTab('all-crawls', document.getElementById('nav-all-crawls'));" style="font-size: 13px; color: var(--accent); cursor: pointer; display: flex; align-items: center; gap: 5px;">مشاهده همه <i class="ph ph-arrow-left"></i></div>
</div>
<div id="dashboard-recent-crawls" style="display: flex; flex-direction: column; gap: 10px;">
<div style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px;">در حال دریافت اطلاعات...</div>
</div>
</div>
</div>
<!-- Crawler Page View -->
<div class="page-view" id="view-crawler" style="display: none; height: 100%;">
<div style="display: flex; height: 100%; gap: 20px; overflow: hidden; min-height: 0;">
<!-- Inner Sidebar -->
<div class="card inner-sidebar" style="width: 250px; flex-shrink: 0; padding: 20px;" onselectstart="return false;">
<h3 class="noselect" style="margin-top: 0; margin-bottom: 12px; font-size: 16px; color: var(--accent);">منوی کاوشگر</h3>
<div style="display: flex; flex-direction: column; gap: 10px;">
<div class="inner-nav-item active" onclick="switchCrawlerTab('new-crawl', this)">کاوش جدید</div>
<div class="inner-nav-item" id="nav-running-crawls" onclick="switchCrawlerTab('running-crawls', this)">کاوش‌های در حال انجام</div>
<div class="inner-nav-item" id="nav-all-crawls" onclick="switchCrawlerTab('all-crawls', this)">کاوش‌های انجام شده</div>
</div>
</div>
<!-- Crawler Main Area -->
<div class="card" style="flex: 1; display: flex; flex-direction: column; overflow-y: auto;">
<!-- Tab: New Crawl -->
<div id="tab-new-crawl" style="display: flex; flex-direction: column; height: 100%;">
<div style="flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-start; margin-top: 30px;">
<div style="text-align: center; margin-bottom: 40px;">
<h2 class="noselect" style="color: var(--accent); font-size: 24px; font-weight: bold; margin-bottom: 5px;">ابزار کاوش هوشمند</h2>
<p style="color: var(--text-muted); font-size: 14px;">برای شروع، پلتفرم و کلیدواژه مورد نظر خود را جستجو کنید</p>
</div>
<div style="background: rgba(18, 23, 33, 0.8); border: 1px solid var(--card-border); padding: 40px; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,240,255,0.05); width: 100%; max-width: 500px; backdrop-filter: blur(10px);">
<div style="margin-bottom: 25px;">
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 10px; text-align: right;">پلتفرم هدف:</label>
<div style="position: relative;">
<i class="ph ph-target" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px;"></i>
<select autocomplete="off" class="custom-select" dir="rtl" id="crawler-platform" onchange="showCrawlerForm()" style="padding-right: 45px;">
<option disabled="" hidden="" selected="" value="">انتخاب کنید</option>
<option value="divar">دیوار</option>
<option value="sheypoor">شیپور (در حال توسعه)</option>
</select>
</div>
</div>
<div id="divar-form" style="display: none;">
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 10px; text-align: right;">کلیدواژه جستجو:</label>
<div style="position: relative; margin-bottom: 20px;">
<i class="ph ph-magnifying-glass" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px;"></i>
<input autocomplete="off" class="custom-input" id="divar-keyword" placeholder="مثلاً: خودرو، لپ‌تاپ..." style="padding-right: 45px;" type="text"/>
</div>
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 10px; text-align: right;">شهر:</label>
<div style="position: relative; margin-bottom: 20px;">
<i class="ph ph-map-pin" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px;"></i>
<select class="custom-input" dir="rtl" id="divar-city" style="padding-right: 45px; cursor: pointer; appearance: none;">
<option value="0">کل ایران</option>
<option value="1">تهران</option>
<option value="2">مشهد</option>
<option value="3">کرج</option>
<option value="4">شیراز</option>
<option value="5">اصفهان</option>
<option value="6">اهواز</option>
<option value="7">تبریز</option>
<option value="8">کرمانشاه</option>
<option value="9">قم</option>
<option value="10">رشت</option>
<option value="11">ارومیه</option>
<option value="12">زاهدان</option>
<option value="13">همدان</option>
<option value="14">کرمان</option>
<option value="15">یزد</option>
<option value="16">اردبیل</option>
<option value="17">بندرعباس</option>
<option value="18">اراک</option>
<option value="19">اسلام‌شهر</option>
<option value="20">زنجان</option>
<option value="21">سنندج</option>
<option value="22">قزوین</option>
<option value="23">خرم‌آباد</option>
<option value="24">گرگان</option>
<option value="25">ساری</option>
<option value="26">شهریار</option>
<option value="27">قدس</option>
<option value="28">کاشان</option>
<option value="29">ملارد</option>
<option value="30">دزفول</option>
</select>
<i class="ph ph-caret-down" style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--text-muted); pointer-events: none;"></i>
</div>
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 10px; text-align: right;">تعداد صفحات بررسی (عمق کاوش):</label>
<div style="position: relative;">
<i class="ph ph-stack" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px;"></i>
<input autocomplete="off" class="custom-input" id="divar-pages" lang="en" min="1" placeholder="مثال: 1" style="font-family: Arial, sans-serif !important; padding-right: 45px; padding-left: 90px; direction: ltr; text-align: center;" type="number" value="1"/>
<div style="position: absolute; left: 5px; top: 50%; transform: translateY(-50%); display: flex; gap: 5px;">
<button class="glow-btn outline" onclick="adjustPages(-1)" style="padding: 0; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; font-size: 16px; margin: 0; border-radius: 8px;" type="button">
<i class="ph ph-minus"></i>
</button>
<button class="glow-btn outline" onclick="adjustPages(1)" style="padding: 0; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; font-size: 16px; margin: 0; border-radius: 8px;" type="button">
<i class="ph ph-plus"></i>
</button>
</div>
</div>
<button class="glow-btn" onclick="startDivarCrawler()" style="margin-top: 30px; width: 100%; padding: 15px; font-size: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center; gap: 10px;">
<i class="ph ph-rocket-launch" style="font-size: 20px;"></i>
                    شروع عملیات کاوش
                  </button>
</div>
<div id="sheypoor-form" style="display: none;">
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 10px; text-align: right;">کلیدواژه جستجو:</label>
<div style="position: relative; margin-bottom: 20px;">
<i class="ph ph-magnifying-glass" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px;"></i>
<input autocomplete="off" class="custom-input" id="sheypoor-keyword" placeholder="مثلاً: خودرو، لپ‌تاپ، استخدام..." style="padding-right: 45px;" type="text"/>
</div>
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 10px; text-align: right;">شهر:</label>
<div style="position: relative; margin-bottom: 20px;">
<i class="ph ph-map-pin" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px;"></i>
<select class="custom-input" dir="rtl" id="sheypoor-city" style="padding-right: 45px; cursor: pointer; appearance: none;">
<option value="0">کل ایران</option>
<option value="1">تهران</option>
<option value="2">مشهد</option>
<option value="3">کرج</option>
<option value="4">شیراز</option>
<option value="5">اصفهان</option>
<option value="6">اهواز</option>
<option value="7">تبریز</option>
<option value="8">کرمانشاه</option>
<option value="9">قم</option>
<option value="10">رشت</option>
<option value="11">ارومیه</option>
<option value="12">زاهدان</option>
<option value="13">همدان</option>
<option value="14">کرمان</option>
<option value="15">یزد</option>
<option value="16">اردبیل</option>
<option value="17">بندرعباس</option>
<option value="18">اراک</option>
<option value="19">اسلام‌شهر</option>
<option value="20">زنجان</option>
<option value="21">سنندج</option>
<option value="22">قزوین</option>
<option value="23">خرم‌آباد</option>
<option value="24">گرگان</option>
<option value="25">ساری</option>
<option value="26">شهریار</option>
<option value="27">قدس</option>
<option value="28">کاشان</option>
<option value="29">ملارد</option>
<option value="30">دزفول</option>
</select>
<i class="ph ph-caret-down" style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--text-muted); pointer-events: none;"></i>
</div>
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 10px; text-align: right;">تعداد صفحات بررسی (عمق کاوش):</label>
<div style="position: relative;">
<i class="ph ph-stack" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px;"></i>
<input autocomplete="off" class="custom-input" id="sheypoor-pages" lang="en" min="1" placeholder="مثال: 1" style="font-family: Arial, sans-serif !important; padding-right: 45px; padding-left: 90px; direction: ltr; text-align: center;" type="number" value="1"/>
<div style="position: absolute; left: 5px; top: 50%; transform: translateY(-50%); display: flex; gap: 5px;">
<button class="glow-btn outline" onclick="adjustPages(-1, 'sheypoor-pages')" style="padding: 0; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; font-size: 16px; margin: 0; border-radius: 8px;" type="button">
<i class="ph ph-minus"></i>
</button>
<button class="glow-btn outline" onclick="adjustPages(1, 'sheypoor-pages')" style="padding: 0; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; font-size: 16px; margin: 0; border-radius: 8px;" type="button">
<i class="ph ph-plus"></i>
</button>
</div>
</div>
<button class="glow-btn" onclick="startSheypoorCrawler()" style="margin-top: 30px; width: 100%; padding: 15px; font-size: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center; gap: 10px;">
<i class="ph ph-rocket-launch" style="font-size: 20px;"></i>
                    شروع عملیات کاوش در شیپور
                  </button>
</div>
</div>
</div>
</div>
<!-- Tab: All Crawls -->
<div id="tab-all-crawls" style="display: none;">
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
<h3 class="noselect" style="margin: 0; font-size: 16px; color: var(--accent); display: flex; align-items: center; gap: 8px;">
<i class="ph ph-database"></i>
                لیست کاوش‌های انجام شده
              </h3>
<button class="glow-btn outline" onclick="loadCompletedCrawls()" style="padding: 8px 15px; font-size: 13px; width: fit-content;">
<i class="ph ph-arrows-clockwise"></i> بروزرسانی
              </button>
</div>
<div id="completed-crawls-container" style="display: flex; flex-direction: column; gap: 15px;">
<p style="color: var(--text-muted); font-size: 14px;">در حال بارگذاری...</p>
</div>
</div>
<!-- Tab: Running Crawls -->
<div id="tab-running-crawls" style="display: none; height: 100%;">
<div class="mobile-stack" style="display: flex; height: 100%; gap: 20px; overflow: hidden; min-height: 0;">
<!-- Active Tasks List -->
<div class="inner-sidebar" style="width: 250px; flex-shrink: 0; background: rgba(18, 23, 33, 0.5); border: 1px solid var(--card-border); border-radius: 12px; padding: 15px; overflow-y: auto;" onselectstart="return false;">
<div style="display: flex; align-items: center; gap: 8px; border-bottom: 1px solid var(--card-border); padding-bottom: 10px; margin-bottom: 15px;">
<i class="ph ph-spinner-gap" id="running-tasks-spinner" style="color: var(--accent); font-size: 18px;"></i>
<h3 class="noselect" style="margin: 0; font-size: 14px;">تسک‌های فعال</h3>
</div>
<div id="active-tasks-list" style="display: flex; flex-direction: column; gap: 10px;">
<p id="no-tasks-msg" style="color: var(--text-muted); font-size: 13px; text-align: center; margin: 20px 0;">هیچ پردازشی فعال نیست.</p>
<!-- Tasks will be injected here via JS -->
</div>
</div>
<!-- Dual-Tab Monitor & Logs (Crawler) -->
<div class="log-monitor-wrapper">
  <div class="log-monitor-header">
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
      <span class="noselect" style="font-size: 14px; font-weight: bold; color: var(--accent); display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-activity" style="font-size: 18px;"></i>
        مانیتورینگ کاوش:
      </span>
      <span id="current-task-name" style="color: white; font-size: 13px; font-weight: normal;">هیچکدام</span>
      <span id="crawler-live-status-pill" style="display: none; font-size: 11px; background: rgba(0, 240, 255, 0.12); color: var(--accent); border: 1px solid rgba(0, 240, 255, 0.3); padding: 3px 10px; border-radius: 20px;">
        <span class="gui-pulse-indicator"></span> در حال اجرا
      </span>
      <button id="btn-header-clear-crawler" type="button" class="log-tab-btn" onclick="clearCrawlerLogsAndGUI()" title="پاکسازی مانیتور و لاگ‌ها" style="display: none; padding: 3px 10px; font-size: 11px; border-radius: 16px; align-items: center; gap: 5px; border: 1px solid rgba(255,255,255,0.12); color: var(--text-muted);">
        <i class="ph ph-trash"></i> پاکسازی
      </button>
    </div>
    <div class="log-tab-pill-box">
      <button type="button" class="log-tab-btn active" id="tab-btn-crawler-gui" onclick="switchMonitorTab('crawler', 'gui')">
        <i class="ph ph-chart-polar"></i> نمای بصری
      </button>
      <button type="button" class="log-tab-btn" id="tab-btn-crawler-terminal" onclick="switchMonitorTab('crawler', 'terminal')">
        <i class="ph ph-terminal-window"></i> کنسول لاگ
      </button>
    </div>
  </div>

  <!-- GUI View Pane -->
  <div id="crawler-gui-container" class="gui-monitor-body">
    <!-- Empty state when no task is selected -->
    <div id="crawler-gui-empty" class="gui-empty-state">
      <div class="gui-empty-icon-circle">
        <i class="ph ph-radar"></i>
      </div>
      <div style="font-size: 15px; font-weight: bold; color: var(--text-main); margin-bottom: 6px;">
        هیچ کاوشی در حال نمایش نیست
      </div>
      <div style="font-size: 13px; color: var(--text-muted); max-width: 320px; line-height: 1.6;">
        یک پردازش را از لیست تسک‌های فعال در سمت راست انتخاب کنید تا آمار، درصد پیشرفت و جریان رویدادها را به صورت زنده مشاهده نمایید.
      </div>
    </div>

    <!-- Live Active Task Content -->
    <div id="crawler-gui-content" style="display: none; flex-direction: column; gap: 15px;">
      <!-- Hero Card -->
      <div class="gui-hero-card">
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
          <span id="crawler-gui-platform-badge" style="font-size: 12px; background: rgba(0, 240, 255, 0.15); color: #00f0ff; border: 1px solid rgba(0, 240, 255, 0.35); padding: 5px 12px; border-radius: 20px; font-weight: bold; display: flex; align-items: center; gap: 6px;">
            <i class="ph ph-storefront"></i> <span id="crawler-gui-platform-text">شیپور</span>
          </span>
          <div>
            <div id="crawler-gui-title" style="font-size: 15px; font-weight: bold; color: white;">کاوش در حال اجرا</div>
            <div id="crawler-gui-subtitle" style="font-size: 12px; color: var(--text-muted); margin-top: 3px;">کلیدواژه: - | شهر: -</div>
          </div>
        </div>
        <div id="crawler-gui-status-tag" style="font-size: 12px; background: rgba(255,255,255,0.06); padding: 5px 12px; border-radius: 20px; color: var(--text-muted); display: flex; align-items: center; gap: 6px;">
          <span class="gui-pulse-indicator" id="crawler-gui-status-dot"></span>
          <span id="crawler-gui-status-text">در حال پردازش...</span>
        </div>
      </div>

      <!-- Progress Bar Card -->
      <div class="gui-progress-card">
        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px;">
          <span style="color: var(--text-muted); display: flex; align-items: center; gap: 6px;">
            <i class="ph ph-hourglass-high" style="color: var(--accent);"></i>
            <span id="crawler-gui-progress-step">در حال دریافت اطلاعات...</span>
          </span>
          <span id="crawler-gui-progress-percent" style="font-weight: bold; color: var(--accent); font-family: monospace; font-size: 15px;">۰%</span>
        </div>
        <div class="gui-progress-track">
          <div id="crawler-gui-progress-bar" class="gui-progress-bar"></div>
        </div>
      </div>

      <!-- 4 KPI Stats Grid -->
      <div class="gui-stats-grid">
        <div class="gui-stat-card cyan">
          <div class="gui-stat-icon-wrapper">
            <i class="ph ph-magnifying-glass-plus"></i>
          </div>
          <div>
            <div class="gui-stat-value" id="crawler-gui-stat-ads">0</div>
            <div class="gui-stat-title">آگهی‌های کشف شده</div>
          </div>
        </div>
        <div class="gui-stat-card green">
          <div class="gui-stat-icon-wrapper">
            <i class="ph ph-phone-call"></i>
          </div>
          <div>
            <div class="gui-stat-value" id="crawler-gui-stat-phones">0</div>
            <div class="gui-stat-title">شماره‌های استخراجی</div>
          </div>
        </div>
        <div class="gui-stat-card purple">
          <div class="gui-stat-icon-wrapper">
            <i class="ph ph-browsers"></i>
          </div>
          <div>
            <div class="gui-stat-value" id="crawler-gui-stat-pages">0 / 0</div>
            <div class="gui-stat-title">صفحات بررسی شده</div>
          </div>
        </div>
        <div class="gui-stat-card amber">
          <div class="gui-stat-icon-wrapper">
            <i class="ph ph-database"></i>
          </div>
          <div>
            <div class="gui-stat-value" id="crawler-gui-stat-saved">0</div>
            <div class="gui-stat-title">ذخیره در دیتابیس</div>
          </div>
        </div>
      </div>

      <!-- Live Event Feed -->
      <div class="gui-stream-container">
        <div class="gui-stream-header">
          <span style="font-size: 13px; font-weight: bold; color: var(--text-main); display: flex; align-items: center; gap: 7px;">
            <i class="ph ph-broadcast" style="color: var(--accent); font-size: 16px;"></i>
            جریان رویدادهای زنده کاوش
          </span>
          <span id="crawler-gui-event-count" style="font-size: 11px; background: rgba(0, 240, 255, 0.1); color: var(--accent); padding: 2px 8px; border-radius: 12px; font-family: monospace;">
            ۰ رویداد
          </span>
        </div>
        <div id="crawler-gui-feed-list" class="gui-stream-list">
          <!-- Feed items dynamically appended -->
        </div>
      </div>
    </div>
  </div>

  <!-- Terminal View Pane -->
  <div id="crawler-terminal-container" style="flex: 1; display: none; min-height: 0; flex-direction: column;">
    <div class="terminal-box" id="crawler-logs" style="flex: 1; margin: 0; border: none; border-radius: 0; background: #080b12; overflow-y: auto;">
      <div style="color: var(--text-muted);">برای مشاهده لاگ‌ها، یک تسک را از لیست انتخاب کنید.</div>
    </div>
  </div>
</div>
</div>
</div>
</div>
</div>
</div>
<!-- view-sender -->
<div class="page-view" id="view-sender" style="display: none; flex: 1; min-height: 0; flex-direction: column;">
<div class="mobile-stack" style="display: flex; gap: 20px; flex: 1; min-height: 0;">
<!-- Configuration Area (Right Box in RTL) -->
<div class="card" style="flex: 1; display: flex; flex-direction: column; padding: 25px; margin: 0;">
<h2 class="noselect" style="margin-top: 0; margin-bottom: 5px; color: var(--text-main); font-size: 20px;">بخش ارسال پیام</h2>
<p style="color: var(--text-muted); font-size: 13px; margin-top: 0; margin-bottom: 25px;">مدیریت و ارسال پیام انبوه به کاربران استخراج شده</p>
<div style="flex: 1; display: flex; flex-direction: column; overflow-y: auto; padding-right: 5px;">
<h3 class="noselect" style="margin-top: 0; margin-bottom: 12px; font-size: 15px; color: var(--accent); display: flex; align-items: center; gap: 8px;"><i class="ph ph-target" style="font-size: 18px; transform: translateY(-1px);"></i> تنظیمات گیرندگان</h3>
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 5px;">منبع شماره‌ها:</label>
<div style="position: relative; margin-bottom: 15px;"><i class="ph ph-list-numbers" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px; z-index: 10;"></i><select class="custom-select" dir="rtl" id="sender-source-type" onchange="toggleSenderSource()" style="padding-right: 45px;">
<option value="crawl">از بانک اطلاعاتی</option>
<option value="manual">وارد کردن دستی شماره‌ها</option>
</select>
</div>
<div id="sender-source-crawl">
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 5px;">انتخاب بانک اطلاعاتی:</label>
<div style="position: relative; margin-bottom: 15px;"><i class="ph ph-database" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px; z-index: 10;"></i><select class="custom-select" dir="rtl" id="sender-crawl-list" style="padding-right: 45px;">
<option value="">در حال بارگذاری...</option>
</select>
</div>
</div>
<div id="sender-source-manual" style="display: none;">
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 5px;">شماره‌ها (هر خط یک شماره):</label>
<textarea class="custom-input" id="sender-manual-numbers" placeholder="09123456789
09351112233" style="margin-bottom: 15px; direction: ltr; text-align: left; resize: none; height: 100px; overflow-y: auto; font-family: monospace; color: #4ade80;"></textarea>
</div>
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 5px;">پلتفرم ارسال:</label>
<div style="position: relative; margin-bottom: 25px;"><i class="ph ph-paper-plane-tilt" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px; z-index: 10;"></i><select class="custom-select" dir="rtl" id="sender-platform" style="padding-right: 45px;">
<option selected="" value="bale">بله</option>
<option value="rubika">روبیکا</option>
<option value="whatsapp">واتساپ</option>
</select>
</div>
<h3 class="noselect" style="margin-top: 0; margin-bottom: 12px; font-size: 15px; color: var(--accent); display: flex; align-items: center; gap: 8px;"><i class="ph ph-text-aa" style="font-size: 18px;"></i> متن پیام</h3>
<label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 5px;">متن پیام خود را بنویسید:</label>
<textarea class="custom-input" id="sender-message" placeholder="سلام، وقت بخیر..." rows="6" style="flex: 1; resize: none; font-family: inherit; line-height: 1.6; min-height: 100px; overflow-y: auto;"></textarea>
</div>
<div style="margin-top: 20px; display: flex; flex-direction: column; gap: 10px;">
  <button id="btn-start-sending" class="glow-btn" onclick="startSending()" style="width: 100%; display: flex; justify-content: center; align-items: center; gap: 8px; font-size: 15px; padding: 12px;">
    <i class="ph ph-paper-plane-right" style="font-size: 18px;"></i> شروع ارسال پیام
  </button>
  <button id="btn-stop-sending" class="glow-btn red" onclick="stopCurrentSending()" style="width: 100%; display: none; justify-content: center; align-items: center; gap: 8px; font-size: 15px; padding: 12px;">
    <i class="ph ph-stop-circle" style="font-size: 18px;"></i> توقف ارسال پیام
  </button>
  <button id="btn-clear-sender" class="glow-btn outline" onclick="clearSenderLogsAndGUI()" style="width: fit-content; min-width: 170px; max-width: 220px; margin: 0 auto; display: none; justify-content: center; align-items: center; gap: 8px; font-size: 13px; padding: 8px 18px; border-radius: 10px; color: var(--text-muted); border-color: rgba(255,255,255,0.15);">
    <i class="ph ph-trash" style="font-size: 16px;"></i> پاکسازی کنسول و مانیتور
  </button>
</div>
</div>
<!-- Dual-Tab Monitor & Logs (Sender) -->
<div class="log-monitor-wrapper">
  <div class="log-monitor-header">
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
      <span class="noselect" style="font-size: 14px; font-weight: bold; color: var(--accent); display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-paper-plane-tilt" style="font-size: 18px;"></i>
        مانیتورینگ ارسال پیام:
      </span>
      <span id="sender-status-badge" style="font-size: 12px; background: rgba(255,255,255,0.08); padding: 4px 12px; border-radius: 20px; color: var(--text-muted); border: 1px solid rgba(255,255,255,0.06);">
        آماده کار
      </span>
      <button id="btn-header-clear-sender" type="button" class="log-tab-btn" onclick="clearSenderLogsAndGUI()" title="پاکسازی مانیتور و لاگ‌ها" style="display: none; padding: 3px 10px; font-size: 11px; border-radius: 16px; align-items: center; gap: 5px; border: 1px solid rgba(255,255,255,0.12); color: var(--text-muted);">
        <i class="ph ph-trash"></i> پاکسازی
      </button>
    </div>
    <div class="log-tab-pill-box">
      <button type="button" class="log-tab-btn active" id="tab-btn-sender-gui" onclick="switchMonitorTab('sender', 'gui')">
        <i class="ph ph-chart-polar"></i> نمای بصری
      </button>
      <button type="button" class="log-tab-btn" id="tab-btn-sender-terminal" onclick="switchMonitorTab('sender', 'terminal')">
        <i class="ph ph-terminal"></i> کنسول لاگ
      </button>
    </div>
  </div>

  <!-- Preserved IDs for existing JS -->
  <div style="display: none;">
    <strong id="sender-stat-total">0</strong>
    <strong id="sender-stat-success">0</strong>
    <strong id="sender-stat-fail">0</strong>
  </div>

  <!-- GUI View Pane -->
  <div id="sender-gui-container" class="gui-monitor-body">
    <!-- Empty state when no campaign is running -->
    <div id="sender-gui-empty" class="gui-empty-state">
      <div class="gui-empty-icon-circle">
        <i class="ph ph-paper-plane"></i>
      </div>
      <div style="font-size: 15px; font-weight: bold; color: var(--text-main); margin-bottom: 6px;">
        سیستم ارسال پیام آماده است
      </div>
      <div style="font-size: 13px; color: var(--text-muted); max-width: 320px; line-height: 1.6;">
        تنظیمات گیرندگان و متن پیام را در کادر سمت راست مشخص کنید و سپس دکمه «شروع ارسال پیام» را بزنید تا روند ارسال به همراه ضداسپم به شکل زنده نمایش یابد.
      </div>
    </div>

    <!-- Live Active Campaign Content -->
    <div id="sender-gui-content" style="display: none; flex-direction: column; gap: 15px;">
      <!-- Hero Card -->
      <div class="gui-hero-card">
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
          <span id="sender-gui-platform-badge" style="font-size: 12px; background: rgba(74, 222, 128, 0.15); color: #4ade80; border: 1px solid rgba(74, 222, 128, 0.35); padding: 5px 12px; border-radius: 20px; font-weight: bold; display: flex; align-items: center; gap: 6px;">
            <i class="ph ph-chat-circle-dots"></i> <span id="sender-gui-platform-text">روبیکا</span>
          </span>
          <div>
            <div id="sender-gui-title" style="font-size: 15px; font-weight: bold; color: white;">کمپین ارسال انبوه</div>
            <div id="sender-gui-subtitle" style="font-size: 12px; color: var(--text-muted); margin-top: 3px;">منبع: بانک اطلاعاتی | تأخیر امنیتی فعال</div>
          </div>
        </div>
        <div id="sender-gui-antispam-box" class="gui-antispam-badge">
          <i class="ph ph-shield-check" style="font-size: 16px;"></i>
          <span id="sender-gui-antispam-text">سیستم ضداسپم: فعال و آماده</span>
        </div>
      </div>

      <!-- Progress Bar Card -->
      <div class="gui-progress-card">
        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px;">
          <span style="color: var(--text-muted); display: flex; align-items: center; gap: 6px;">
            <i class="ph ph-paper-plane-right" style="color: #10b981;"></i>
            <span id="sender-gui-progress-step">در حال ارسال پیام‌ها به ترتیب نوبت...</span>
          </span>
          <span id="sender-gui-progress-percent" style="font-weight: bold; color: #10b981; font-family: monospace; font-size: 15px;">۰%</span>
        </div>
        <div class="gui-progress-track">
          <div id="sender-gui-progress-bar" class="gui-progress-bar sender"></div>
        </div>
      </div>

      <!-- 4 KPI Stats Grid -->
      <div class="gui-stats-grid">
        <div class="gui-stat-card cyan">
          <div class="gui-stat-icon-wrapper">
            <i class="ph ph-users-three"></i>
          </div>
          <div>
            <div class="gui-stat-value" id="sender-gui-stat-total-display">0</div>
            <div class="gui-stat-title">کل مخاطبان معتبر</div>
          </div>
        </div>
        <div class="gui-stat-card green">
          <div class="gui-stat-icon-wrapper">
            <i class="ph ph-check-circle"></i>
          </div>
          <div>
            <div class="gui-stat-value" id="sender-gui-stat-success-display">0</div>
            <div class="gui-stat-title">ارسال‌های موفق</div>
          </div>
        </div>
        <div class="gui-stat-card red">
          <div class="gui-stat-icon-wrapper">
            <i class="ph ph-x-circle"></i>
          </div>
          <div>
            <div class="gui-stat-value" id="sender-gui-stat-fail-display">0</div>
            <div class="gui-stat-title">خطا / ناموفق</div>
          </div>
        </div>
        <div class="gui-stat-card purple">
          <div class="gui-stat-icon-wrapper">
            <i class="ph ph-funnel"></i>
          </div>
          <div>
            <div class="gui-stat-value" id="sender-gui-stat-filtered-display">0</div>
            <div class="gui-stat-title">پالایش شماره‌های باطل</div>
          </div>
        </div>
      </div>

      <!-- Live Recipients Stream -->
      <div class="gui-stream-container">
        <div class="gui-stream-header">
          <span style="font-size: 13px; font-weight: bold; color: var(--text-main); display: flex; align-items: center; gap: 7px;">
            <i class="ph ph-list-checks" style="color: #10b981; font-size: 16px;"></i>
            وضعیت لحظه‌ای تحویل به گیرندگان
          </span>
          <span id="sender-gui-delivery-count" style="font-size: 11px; background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 2px 8px; border-radius: 12px; font-family: monospace;">
            ۰ مورد پردازش شد
          </span>
        </div>
        <div id="sender-gui-recipient-list" class="gui-stream-list">
          <!-- Delivery items dynamically appended -->
        </div>
      </div>
    </div>
  </div>

  <!-- Terminal View Pane -->
  <div id="sender-terminal-container" style="flex: 1; display: none; min-height: 0; flex-direction: column;">
    <div class="terminal-box" id="sender-logs" style="flex: 1; margin: 0; border: none; border-radius: 0; background: #080b12; overflow-y: auto;">
      <div style="color: var(--text-muted);">&gt; سیستم ارسال پیام آماده است...</div>
    </div>
  </div>
</div>
</div>
</div>
<!-- view-database -->
<div class="page-view" id="view-database" style="display: none; flex: 1; min-height: 0; flex-direction: column;">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
    <div>
      <h2 class="noselect" style="margin: 0 0 5px 0; color: var(--text-main); font-size: 20px; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-database" style="color: var(--accent);"></i> بانک اطلاعاتی
      </h2>
      <p style="color: var(--text-muted); font-size: 13px; margin: 0;">مدیریت، بارگزاری و ترکیب داده‌ها و آگهی‌های استخراج‌شده</p>
    </div>
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
      <button class="glow-btn" onclick="openImportDatabaseModal()" style="padding: 8px 16px; font-size: 13px; width: fit-content; display: flex; align-items: center; gap: 6px; border-radius: 20px;">
        <i class="ph ph-cloud-arrow-up" style="font-size: 17px;"></i> بارگزاری بانک جدید (JSON)
      </button>
      <button class="glow-btn purple" onclick="openMergeDatabasesModal()" style="padding: 8px 16px; font-size: 13px; width: fit-content; display: flex; align-items: center; gap: 6px; border-radius: 20px;">
        <i class="ph ph-git-merge" style="font-size: 17px;"></i> ترکیب بانک‌های اطلاعاتی
      </button>
      <button class="glow-btn outline" onclick="loadDatabaseCrawls()" style="padding: 8px 15px; font-size: 13px; width: fit-content; display: flex; align-items: center; gap: 6px; border-radius: 20px;">
        <i class="ph ph-arrows-clockwise" style="font-size: 17px;"></i> بروزرسانی
      </button>
    </div>
  </div>
  
  <div id="database-container" style="display: flex; flex-direction: column; gap: 15px; overflow-y: auto; padding-right: 5px; flex: 1;">
    <p style="color: var(--text-muted); font-size: 14px;">در حال بارگذاری...</p>
  </div>
</div>

<!-- view-settings -->
<div class="page-view" id="view-settings" style="display: none; height: 100%;">
<div class="mobile-stack" style="display: flex; height: 100%; gap: 20px; overflow: hidden; min-height: 0;">
<!-- Settings Inner Sidebar -->
<div class="inner-sidebar" style="width: 250px; flex-shrink: 0; background: rgba(18, 23, 33, 0.5); border: 1px solid var(--card-border); border-radius: 12px; padding: 20px;" onselectstart="return false;">
<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 25px;">
<i class="ph ph-gear" style="color: var(--accent); font-size: 22px;"></i>
<h3 class="noselect" style="margin: 0; font-size: 16px;">تنظیمات سیستم</h3>
</div>
<div style="display: flex; flex-direction: column; gap: 10px;">
<div class="inner-nav-item" id="nav-settings-crawler" onclick="switchSettingsTab('crawler')">پیکربندی کاوشگرها</div>
<div class="inner-nav-item" id="nav-settings-platforms" onclick="switchSettingsTab('platforms')">پیکربندی پیام‌رسان‌ها</div>
<div class="inner-nav-item active" id="nav-settings-sessions" onclick="switchSettingsTab('sessions')">نشست‌ها</div>
<div class="inner-nav-item" id="nav-settings-proxy" onclick="switchSettingsTab('proxy')">مدیریت پروکسی‌ها</div>
<div class="inner-nav-item" id="nav-settings-backup" onclick="switchSettingsTab('backup')">بکاپ و بازگردانی</div>
</div>
</div>
<!-- Settings Main Area -->
<div style="flex: 1; display: flex; flex-direction: column; overflow-y: auto;">
<!-- Crawler Settings Tab -->
<div id="settings-tab-crawler" style="display: none;">
<h3 class="noselect" style="margin-top: 0; margin-bottom: 25px; font-size: 16px; display: flex; align-items: center; gap: 8px;">
<i class="ph ph-sliders" style="font-size: 18px; transform: translateY(-1px);"></i>
                پیکربندی رفتار کاوشگرها
              </h3>
<p style="color: var(--text-muted); font-size: 14px; margin-bottom: 30px;">
                در این بخش می‌توانید سرعت، تاخیر و سایر تنظیمات حیاتی ربات‌های کاوشگر را شخصی‌سازی کنید.
              </p>
<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
<!-- Divar Config Card -->
<div class="card" style="padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
<div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
<img height="30" src="assets/images/divar_logo.ico" style="border-radius: 8px;" width="30"/>
<div>
<h4 style="margin: 0; font-size: 15px;">تنظیمات دیوار</h4>
<div class="status-text">دیوار</div>
</div>
</div>
<div style="margin-bottom: 15px;">
<label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">تأخیر بین درخواست‌ها (ثانیه)</label>
<div style="display: flex; align-items: center; gap: 10px;">
<button onclick="document.getElementById('config-divar-delay').stepDown()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; width: 35px; height: 35px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'"><i class="ph ph-minus"></i></button>
<input class="custom-input" id="config-divar-delay" lang="en" min="0" step="0.1" style="font-family: Arial, sans-serif !important; width: 100%; direction: ltr; text-align: center;" type="number" value="1.5"/>
<button onclick="document.getElementById('config-divar-delay').stepUp()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; width: 35px; height: 35px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'"><i class="ph ph-plus"></i></button>
</div>
<div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">* عدد کمتر = سرعت بیشتر (خطر بن شدن)</div>
</div>
<button class="glow-btn" onclick="saveCrawlerConfig('divar', this)" style="width: 100%;">ذخیره تنظیمات</button>
</div>
<!-- Sheypoor Config Card -->
<div class="card" style="padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
<div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
<img height="30" src="assets/images/sheypoor_logo.svg" style="border-radius: 8px;" width="30"/>
<div>
<h4 style="margin: 0; font-size: 15px;">تنظیمات شیپور</h4>
<div class="status-text">شیپور</div>
</div>
</div>
<div style="margin-bottom: 15px;">
<label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">تأخیر بین درخواست‌ها (ثانیه)</label>
<div style="display: flex; align-items: center; gap: 10px;">
<button onclick="document.getElementById('config-sheypoor-delay').stepDown()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; width: 35px; height: 35px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'"><i class="ph ph-minus"></i></button>
<input class="custom-input" id="config-sheypoor-delay" lang="en" min="0" step="0.1" style="font-family: Arial, sans-serif !important; width: 100%; direction: ltr; text-align: center;" type="number" value="1.5"/>
<button onclick="document.getElementById('config-sheypoor-delay').stepUp()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; width: 35px; height: 35px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'"><i class="ph ph-plus"></i></button>
</div>
<div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">* عدد کمتر = سرعت بیشتر (خطر بن شدن)</div>
</div>
<button class="glow-btn" onclick="saveCrawlerConfig('sheypoor', this)" style="width: 100%;">ذخیره تنظیمات</button>
</div>
</div>
</div>
<!-- Platforms Tab -->
<div id="settings-tab-platforms" style="display: none;">
<h3 class="noselect" style="margin-top: 0; margin-bottom: 25px; font-size: 16px; display: flex; align-items: center; gap: 8px;">

                پیکربندی پیام‌رسان‌ها
              </h3>
<p style="color: var(--text-muted); font-size: 14px; margin-bottom: 30px;">
                در این بخش می‌توانید سرعت، تاخیر و سایر تنظیمات ربات‌های ارسال پیام را شخصی‌سازی کنید.
              </p>
<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
<!-- Rubika Config Card -->
<div class="card" style="padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
<div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
<img height="32" src="assets/images/rubika_logo.png" style="border-radius: 8px; filter: drop-shadow(0 0 5px rgba(29, 177, 101, 0.4));" width="32"/>
<div>
<h4 style="margin: 0; font-size: 15px;">تنظیمات پیام‌رسان روبیکا</h4>
<div class="status-text">روبیکا</div>
</div>
</div>
<div style="margin-bottom: 15px;">
<label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">تأخیر بین ارسال پیام‌ها (ثانیه)</label>
<div style="display: flex; align-items: center; gap: 10px;">
<button onclick="document.getElementById('config-rubika-delay').stepDown()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; width: 35px; height: 35px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'"><i class="ph ph-minus"></i></button>
<input class="custom-input" id="config-rubika-delay" lang="en" min="0" step="1" style="font-family: Arial, sans-serif !important; width: 100%; direction: ltr; text-align: center;" type="number" value="15"/>
<button onclick="document.getElementById('config-rubika-delay').stepUp()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; width: 35px; height: 35px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'"><i class="ph ph-plus"></i></button>
</div>
<div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">* عدد کمتر = سرعت بیشتر (خطر مسدودی حساب)</div>
</div>
<button class="glow-btn" onclick="saveCrawlerConfig('rubika', this)" style="width: 100%;">ذخیره تنظیمات</button>
</div>
<!-- Bale Config Card -->
<div class="card" style="padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
<div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
<img height="32" src="assets/images/bale_logo.png" style="border-radius: 8px; filter: drop-shadow(0 0 5px rgba(29, 177, 101, 0.4));" width="32"/>
<div>
<h4 style="margin: 0; font-size: 15px;">تنظیمات پیام‌رسان بله</h4>
<div class="status-text">بله</div>
</div>
</div>
<div style="margin-bottom: 15px;">
<label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">تأخیر بین ارسال پیام‌ها (ثانیه)</label>
<div style="display: flex; align-items: center; gap: 10px;">
<button onclick="document.getElementById('config-bale-delay').stepDown()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; width: 35px; height: 35px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'"><i class="ph ph-minus"></i></button>
<input class="custom-input" id="config-bale-delay" lang="en" min="0" step="1" style="font-family: Arial, sans-serif !important; width: 100%; direction: ltr; text-align: center;" type="number" value="15"/>
<button onclick="document.getElementById('config-bale-delay').stepUp()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; width: 35px; height: 35px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'"><i class="ph ph-plus"></i></button>
</div>
<div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">* عدد کمتر = سرعت بیشتر (خطر مسدودی حساب)</div>
</div>
<button class="glow-btn" onclick="saveCrawlerConfig('bale', this)" style="width: 100%;">ذخیره تنظیمات</button>
</div>


<div class="card" style="padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
<div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
<img height="32" src="assets/images/whatsapp_logo.svg" style="border-radius: 8px; filter: drop-shadow(0 0 5px rgba(37, 211, 102, 0.4));" width="32"/>
<div>
<h4 style="margin: 0; font-size: 15px;">تنظیمات پیام‌رسان واتساپ</h4>
<div class="status-text">واتساپ</div>
</div>
</div>
<div style="margin-bottom: 15px;">
<label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">تأخیر بین ارسال پیام‌ها (ثانیه)</label>
<div style="display: flex; align-items: center; gap: 10px;">
<button onclick="document.getElementById('config-whatsapp-delay').stepDown()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; width: 35px; height: 35px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'"><i class="ph ph-minus"></i></button>
<input class="custom-input" id="config-whatsapp-delay" lang="en" min="0" step="1" style="font-family: Arial, sans-serif !important; width: 100%; direction: ltr; text-align: center;" type="number" value="15"/>
<button onclick="document.getElementById('config-whatsapp-delay').stepUp()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; width: 35px; height: 35px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'"><i class="ph ph-plus"></i></button>
</div>
<div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">* عدد کمتر = سرعت بیشتر (خطر مسدودی حساب)</div>
</div>
<button class="glow-btn" onclick="saveCrawlerConfig('whatsapp', this)" style="width: 100%;">ذخیره تنظیمات</button>
</div>
</div>
</div>
<!-- Platforms Tab -->

<!-- Sessions Tab -->
<div id="settings-tab-sessions">
<h3 class="noselect" style="margin-top: 0; margin-bottom: 25px; font-size: 16px; display: flex; align-items: center; gap: 8px;">
<i class="ph ph-key" style="font-size: 18px; transform: translateY(-1px);"></i>
                مدیریت نشست‌های فعال
              </h3>
<p style="color: var(--text-muted); font-size: 14px; margin-bottom: 30px;">
              برای اتصال سیستم به پلتفرم‌های مختلف (مثل دیوار، شیپور و...) وضعیت نشست آن‌ها را بررسی کرده و در صورت نیاز توکن جدید ثبت کنید.
            </p>
<!-- Services Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
<!-- Divar Card -->
<div id="card-divar" style="background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(0, 240, 255, 0.15); border-radius: 15px; padding: 25px; transition: 0.3s;">
<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
<div style="display: flex; align-items: center; gap: 12px;">
<div style="width: 45px; height: 45px; background: rgba(0,0,0,0.3); border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.05);">
<img height="28" src="assets/images/divar_logo.ico" style="border-radius: 6px;" width="28"/>
</div>
<div>
<h4 class="noselect" style="margin: 0 0 5px 0; font-size: 15px; color: white;">دیوار</h4>
<div id="badge-divar" style="font-size: 11px; color: var(--text-muted);">نیاز به بررسی</div>
</div>
</div>
</div>
<!-- Action Area -->
<div id="divar-session-action">
<button class="glow-btn" onclick="checkDivarSessionUI()" style="width: 100%;">بررسی وضعیت نشست دیوار</button>
</div>
<!-- Input Form (Hidden by default) -->
<div id="divar-session-form" style="display: none; margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px;">
<!-- Auto Login (SMS) -->
<div id="divar-auto-login">
<p style="font-size: 13px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">جهت اتصال خودکار به دیوار، شماره موبایل خود را وارد کنید تا کد تایید ارسال شود:</p>
<div id="divar-phone-step">
<input autocomplete="off" class="custom-input" id="input-divar-phone" placeholder="مثلاً 09123456789" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr;" type="text"/>
<button class="glow-btn" onclick="requestDivarCode()" style="width: 100%;">ارسال کد تایید پیامکی</button>
</div>
<div id="divar-code-step" style="display: none;">
<input autocomplete="off" class="custom-input" id="input-divar-code" placeholder="کد 6 رقمی پیامک شده" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr; text-align: center; letter-spacing: 5px; font-weight: bold;" type="text"/>
<button class="glow-btn" onclick="verifyDivarCode()" style="width: 100%;">تایید و اتصال به دیوار</button>
<button onclick="resetDivarAuth()" style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: transparent; color: var(--text-muted); border: none; cursor: pointer; margin-top: 5px;">تغییر شماره / تلاش مجدد</button>
</div>
</div>
<div style="text-align: center; margin: 15px 0;">
<span style="font-size: 11px; color: rgba(255,255,255,0.2);">──────── یا ────────</span>
</div>
<!-- Manual Login -->
<div id="divar-manual-login">
<p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">در صورت بروز مشکل در پیامک، توکن (Token) خود را مستقیماً وارد کنید:</p>
<input autocomplete="off" class="custom-input" id="input-divar-token" placeholder="eyJhGciOiJIUzI1Ni..." style="width: 100%; font-size: 12px; padding: 10px; margin-bottom: 10px; direction: ltr; font-family: monospace;" type="text"/>
<button onclick="saveDivarTokenUI()" style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: rgba(255,255,255,0.05); color: white; border: 1px solid rgba(255,255,255,0.1); cursor: pointer;">ثبت توکن دستی</button>
</div>
</div>
</div>
<!-- Sheypoor Card -->
<div id="card-sheypoor" style="background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(0, 240, 255, 0.15); border-radius: 15px; padding: 25px; transition: 0.3s;">
<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
<div style="display: flex; align-items: center; gap: 12px;">
<div style="width: 45px; height: 45px; background: rgba(0,0,0,0.3); border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.05);">
<img height="28" src="assets/images/sheypoor_logo.svg" style="border-radius: 6px;" width="28"/>
</div>
<div>
<h4 class="noselect" style="margin: 0 0 5px 0; font-size: 15px; color: white;">شیپور</h4>
<div id="badge-sheypoor" style="font-size: 11px; color: var(--text-muted);">نیاز به بررسی</div>
</div>
</div>
</div>
<!-- Action Area -->
<div id="sheypoor-session-action">
<button class="glow-btn" onclick="checkSheypoorSessionUI()" style="width: 100%;">بررسی وضعیت نشست شیپور</button>
</div>
<!-- Input Form (Hidden by default) -->
<div id="sheypoor-session-form" style="display: none; margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px;">
<!-- Auto Login (SMS) -->
<div id="sheypoor-auto-login">
<p style="font-size: 13px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">جهت اتصال خودکار به شیپور، شماره موبایل خود را وارد کنید تا کد تایید ارسال شود:</p>
<div id="sheypoor-phone-step">
<input autocomplete="off" class="custom-input" id="input-sheypoor-phone" placeholder="مثلاً 09123456789" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr;" type="text"/>
<button class="glow-btn" onclick="requestSheypoorCode()" style="width: 100%;">ارسال کد تایید پیامکی</button>
</div>
<div id="sheypoor-code-step" style="display: none;">
<input autocomplete="off" class="custom-input" id="input-sheypoor-code" placeholder="کد ۴ رقمی پیامک شده" maxlength="4" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr; text-align: center; letter-spacing: 5px; font-weight: bold;" type="text"/>
<button class="glow-btn" onclick="verifySheypoorCode()" style="width: 100%;">تایید و اتصال به شیپور</button>
<button onclick="resetSheypoorAuth()" style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: transparent; color: var(--text-muted); border: none; cursor: pointer; margin-top: 5px;">تغییر شماره / تلاش مجدد</button>
</div>
</div>
<div style="text-align: center; margin: 15px 0;">
<span style="font-size: 11px; color: rgba(255,255,255,0.2);">──────── یا ────────</span>
</div>
<!-- Manual Login -->
<div id="sheypoor-manual-login">
<p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">در صورت تمایل، توکن احراز هویت شیپور (Bearer Token) را مستقیماً وارد کنید:</p>
<input autocomplete="off" class="custom-input" id="input-sheypoor-token" placeholder="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..." style="width: 100%; font-size: 12px; padding: 10px; margin-bottom: 10px; direction: ltr; font-family: monospace;" type="text"/>
<button onclick="saveSheypoorTokenUI()" style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: rgba(255,255,255,0.05); color: white; border: 1px solid rgba(255,255,255,0.1); cursor: pointer;">ثبت توکن دستی شیپور</button>
</div>
</div>
</div>
<!-- Rubika Card -->
<div id="card-rubika" style="background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(0, 240, 255, 0.15); border-radius: 15px; padding: 25px; transition: 0.3s;">
<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
<div style="display: flex; align-items: center; gap: 12px;">
<div style="width: 45px; height: 45px; background: rgba(0,0,0,0.3); border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.05);">
<img height="32" src="assets/images/rubika_logo.png" style="border-radius: 8px; filter: drop-shadow(0 0 5px rgba(29, 177, 101, 0.4));" width="32"/>
</div>
<div>
<h4 class="noselect" style="margin: 0 0 5px 0; font-size: 15px; color: white;">روبیکا</h4>
<div id="badge-rubika" style="font-size: 11px; color: var(--text-muted);">نیاز به بررسی</div>
</div>
</div>
</div>
<!-- Action Area -->
<div id="rubika-session-action">
<button class="glow-btn" onclick="checkRubikaSessionUI()" style="width: 100%;">بررسی وضعیت نشست روبیکا</button>
</div>
<!-- Input Form (Hidden by default) -->
<div id="rubika-session-form" style="display: none; margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px;">
<!-- Auto Login (SMS) -->
<div id="rubika-auto-login">
<p style="font-size: 13px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">جهت اتصال خودکار به روبیکا، شماره موبایل خود را وارد کنید تا کد تایید ارسال شود:</p>
<div id="rubika-phone-step">
<input autocomplete="off" class="custom-input" id="input-rubika-phone" placeholder="مثلاً 09123456789" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr;" type="text"/>
<button class="glow-btn" onclick="requestRubikaCode()" style="width: 100%;">ارسال کد تایید پیامکی</button>
</div>
<div id="rubika-code-step" style="display: none;">
<input autocomplete="off" class="custom-input" id="input-rubika-code" placeholder="کد 6 رقمی پیامک شده" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr; text-align: center; letter-spacing: 5px; font-weight: bold;" type="text"/>
<button class="glow-btn" onclick="verifyRubikaCode()" style="width: 100%;">تایید و اتصال به روبیکا</button>
<button onclick="resetRubikaAuth()" style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: transparent; color: var(--text-muted); border: none; cursor: pointer; margin-top: 5px;">تغییر شماره / تلاش مجدد</button>
</div>
</div>
<div style="text-align: center; margin: 15px 0;">
<span style="font-size: 11px; color: rgba(255,255,255,0.2);">──────── یا ────────</span>
</div>
<!-- Manual Login -->
<div id="rubika-manual-login">
<p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">در صورت بروز مشکل در پیامک، توکن (Token) خود را مستقیماً وارد کنید:</p>
<input autocomplete="off" class="custom-input" id="input-rubika-token" placeholder="eyJhGciOiJIUzI1Ni..." style="width: 100%; font-size: 12px; padding: 10px; margin-bottom: 10px; direction: ltr; font-family: monospace;" type="text"/>
<button onclick="saveRubikaTokenUI()" style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: rgba(255,255,255,0.05); color: white; border: 1px solid rgba(255,255,255,0.1); cursor: pointer;">ثبت توکن دستی</button>
</div>
</div>
</div>
<!-- Bale Card -->
<div id="card-bale" style="background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(0, 240, 255, 0.15); border-radius: 15px; padding: 25px; transition: 0.3s;">
<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
<div style="display: flex; align-items: center; gap: 12px;">
<div style="width: 45px; height: 45px; background: rgba(0,0,0,0.3); border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.05);">
<img height="32" src="assets/images/bale_logo.png" style="border-radius: 8px; filter: drop-shadow(0 0 5px rgba(29, 177, 101, 0.4));" width="32"/>
</div>
<div>
<h4 class="noselect" style="margin: 0 0 5px 0; font-size: 15px; color: white;">بله</h4>
<div id="badge-bale" style="font-size: 11px; color: var(--text-muted);">نیاز به بررسی</div>
</div>
</div>
</div>
<!-- Action Area -->
<div id="bale-session-action">
<button class="glow-btn" onclick="checkBaleSessionUI()" style="width: 100%;">بررسی وضعیت نشست بله</button>
</div>
<!-- Input Form (Hidden by default) -->
<div id="bale-session-form" style="display: none; margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px;">
<!-- Auto Login (SMS) -->
<div id="bale-auto-login">
<p style="font-size: 13px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">جهت اتصال خودکار به بله، شماره موبایل خود را وارد کنید تا کد تایید ارسال شود:</p>
<div id="bale-phone-step">
<input autocomplete="off" class="custom-input" id="input-bale-phone" placeholder="مثلاً 09123456789" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr;" type="text"/>
<button class="glow-btn" onclick="requestBaleCode()" style="width: 100%;">ارسال کد تایید پیامکی</button>
</div>
<div id="bale-code-step" style="display: none;">
<input autocomplete="off" class="custom-input" id="input-bale-code" placeholder="کد 6 رقمی پیامک شده" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr; text-align: center; letter-spacing: 5px; font-weight: bold;" type="text"/>
<button class="glow-btn" onclick="verifyBaleCode()" style="width: 100%;">تایید و اتصال به بله</button>
<button onclick="resetBaleAuth()" style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: transparent; color: var(--text-muted); border: none; cursor: pointer; margin-top: 5px;">تغییر شماره / تلاش مجدد</button>
</div>
</div>
<div style="text-align: center; margin: 15px 0;">
<span style="font-size: 11px; color: rgba(255,255,255,0.2);">──────── یا ────────</span>
</div>
<!-- Manual Login -->
<div id="bale-manual-login">
<p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">در صورت بروز مشکل در پیامک، توکن (Token) خود را مستقیماً وارد کنید:</p>
<input autocomplete="off" class="custom-input" id="input-bale-token" placeholder="eyJhGciOiJIUzI1Ni..." style="width: 100%; font-size: 12px; padding: 10px; margin-bottom: 10px; direction: ltr; font-family: monospace;" type="text"/>
<button onclick="saveBaleTokenUI()" style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: rgba(255,255,255,0.05); color: white; border: 1px solid rgba(255,255,255,0.1); cursor: pointer;">ثبت توکن دستی</button>
</div>
</div>
</div>
<!-- Placeholder for future sites -->

<div id="card-whatsapp" style="background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(0, 240, 255, 0.15); border-radius: 15px; padding: 25px; transition: 0.3s;">
<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
<div style="display: flex; align-items: center; gap: 12px;">
<div style="width: 45px; height: 45px; background: rgba(0,0,0,0.3); border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.05);">
<img height="28" src="assets/images/whatsapp_logo.svg" style="border-radius: 6px;" width="28"/>
</div>
<div>
<h4 class="noselect" style="margin: 0 0 5px 0; font-size: 15px; color: white;">واتساپ</h4>
<div id="badge-whatsapp" style="font-size: 11px; color: var(--text-muted);">نیاز به بررسی</div>
</div>
</div>
</div>
<div id="whatsapp-session-action">
<button class="glow-btn" onclick="checkWhatsappSessionUI()" style="width: 100%;">بررسی وضعیت نشست واتساپ</button>
</div>
<div id="whatsapp-session-form" style="display: none; margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px;">
<div id="whatsapp-auto-login">
<p style="font-size: 13px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">جهت اتصال به واتساپ، شماره موبایل خود را وارد کنید تا کد اتصال تولید شود:</p>
<div id="whatsapp-phone-step">
<input autocomplete="off" class="custom-input" id="whatsapp-phone-input" placeholder="مثال: 09123456789 یا 989..." style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr; text-align: left;" type="text"/>
<button class="glow-btn" onclick="requestWhatsappCode()" style="width: 100%;">دریافت کد اتصال</button>
</div>
<div id="whatsapp-code-step" style="display: none; text-align: center;">
<div style="font-size: 13px; color: #4ade80; font-weight: bold; margin-bottom: 10px;">کد اتصال شما تولید شد (کد پیامک نمی‌شود):</div>
<div id="whatsapp-pairing-code" style="font-size: 26px; font-weight: bold; letter-spacing: 6px; color: #25d366; background: rgba(0,0,0,0.6); border: 1px dashed rgba(37, 211, 102, 0.4); padding: 15px; border-radius: 12px; margin-bottom: 15px; font-family: monospace;">----</div>
<div style="background: rgba(37, 211, 102, 0.08); border: 1px solid rgba(37, 211, 102, 0.25); border-radius: 10px; padding: 12px 16px; margin-bottom: 15px; text-align: right; font-size: 12px; line-height: 1.9; color: #e2e8f0;">
  <div style="font-weight: bold; color: #25d366; margin-bottom: 5px; display: flex; align-items: center; gap: 6px;">
    <i class="ph ph-device-mobile" style="font-size: 16px;"></i> مراحل وارد کردن کد در واتساپ گوشی:
  </div>
  <ol style="margin: 0; padding-right: 18px; color: var(--text-muted);">
    <li>در گوشی خود وارد برنامه <b>WhatsApp</b> شوید.</li>
    <li>به منوی <b>تنظیمات (Settings) &gt; دستگاه‌های متصل (Linked devices)</b> بروید.</li>
    <li>روی <b>اتصال یک دستگاه (Link a device)</b> بزنید.</li>
    <li>پایین صفحه گزینه <b>اتصال با شماره تلفن (Link with phone number instead)</b> را لمس کنید و <b>کد بالا</b> را وارد نمایید.</li>
  </ol>
</div>
<button class="glow-btn" id="whatsapp-wait-btn" onclick="checkWhatsappStatusContinuous()" style="width: 100%;">در حال انتظار برای تایید شما در گوشی...</button>
<button onclick="resetWhatsappAuth()" style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: transparent; color: var(--text-muted); border: none; cursor: pointer; margin-top: 5px;">تغییر شماره / تلاش مجدد</button>
</div>
</div>
</div>
</div>
<div style="background: rgba(18, 23, 33, 0.3); border: 1px dashed rgba(255, 255, 255, 0.1); border-radius: 15px; padding: 25px; display: flex; align-items: center; justify-content: center; opacity: 0.5;">
<div style="text-align: center;">
<i class="ph ph-plus" style="font-size: 24px; color: var(--text-muted); margin-bottom: 5px;"></i>
<div style="font-size: 13px; color: var(--text-muted);">پلتفرم‌های جدید (به زودی)</div>
</div>
</div>
</div>
</div>
<!-- Proxy Settings Tab -->
<div id="settings-tab-proxy" style="display: none;">
  <div style="margin-bottom: 20px;">
    <h3 class="noselect" style="margin: 0 0 6px 0; font-size: 16px; display: flex; align-items: center; gap: 8px;">
      <i class="ph ph-shield-check" style="font-size: 20px; color: var(--accent); transform: translateY(-1px);"></i>
      مدیریت و پیکربندی پروکسی (Proxy Settings)
    </h3>
    <p style="color: var(--text-muted); font-size: 13.5px; margin: 0; line-height: 1.6;">
      پیکربندی پروکسی برای عبور ترافیک از فیلترینگ و تحریم‌های پلتفرم‌ها. با فعال‌سازی، کلیه تبادلات شبکه واتساپ (ساخت سشن و ارسال پیام) از طریق این پروکسی هدایت می‌شوند.
    </p>
  </div>

  <div class="proxy-tab-wrapper" style="display: grid; grid-template-columns: 1fr; max-width: 780px; gap: 20px;">
    <!-- Main Proxy Card -->
    <div class="card proxy-settings-card" id="card-proxy-settings" style="padding: 24px; background: rgba(18, 23, 33, 0.65); border: 1px solid rgba(0, 240, 255, 0.25); border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.35);">
      
      <!-- Header status bar inside card -->
      <div class="proxy-card-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; padding-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.07); flex-wrap: wrap; gap: 12px;">
        <div class="proxy-card-header-left" style="display: flex; align-items: center; gap: 12px;">
          <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(0, 240, 255, 0.1); border: 1px solid rgba(0, 240, 255, 0.3); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i class="ph ph-globe-hemisphere-west" style="font-size: 24px; color: var(--accent);"></i>
          </div>
          <div>
            <h4 style="margin: 0; font-size: 15px; color: white;">پروکسی اختصاصی واتساپ و سیستم</h4>
            <div id="proxy-status-badge" style="font-size: 11.5px; color: var(--text-muted); margin-top: 2px;">
              <span style="color: #94a3b8;"><i class="ph ph-circle"></i> وضعیت: بررسی نشده</span>
            </div>
          </div>
        </div>

        <!-- Master Switch -->
        <label class="proxy-master-switch" style="display: flex; align-items: center; gap: 10px; cursor: pointer; background: rgba(0,0,0,0.3); padding: 8px 16px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.1); user-select: none;">
          <input type="checkbox" id="proxy-enable-switch" onchange="toggleProxyForm(this.checked)" style="width: 18px; height: 18px; accent-color: var(--accent); cursor: pointer;">
          <span style="font-size: 13px; font-weight: bold; color: white;">فعال‌سازی پروکسی</span>
        </label>
      </div>

      <!-- Form Fields -->
      <div id="proxy-form-body">
        <div class="proxy-grid-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
          <!-- Proxy Type -->
          <div>
            <label style="display: block; font-size: 13px; color: var(--text-main); margin-bottom: 7px; font-weight: 500;">نوع پروتکل (Protocol):</label>
            <div style="position: relative;">
              <select id="proxy-type" class="custom-input custom-select" style="width: 100%; font-size: 13.5px; padding-left: 12px; padding-right: 40px; cursor: pointer;">
                <option value="socks5" selected>SOCKS5</option>
                <option value="http">HTTP</option>
              </select>
              <i class="ph ph-brackets-curly" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 18px; pointer-events: none;"></i>
            </div>
          </div>

          <!-- Port -->
          <div>
            <label style="display: block; font-size: 13px; color: var(--text-main); margin-bottom: 7px; font-weight: 500;">پورت سرور (Port):</label>
            <div style="position: relative;">
              <input type="number" id="proxy-port" class="custom-input" placeholder="1080" value="1080" min="1" max="65535" lang="en" style="width: 100%; direction: ltr; font-family: Arial, sans-serif !important; font-size: 14px; padding-left: 12px; padding-right: 40px;">
              <i class="ph ph-hash" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 18px; pointer-events: none;"></i>
            </div>
          </div>
        </div>

        <!-- Host -->
        <div style="margin-bottom: 16px;">
          <label style="display: block; font-size: 13px; color: var(--text-main); margin-bottom: 7px; font-weight: 500;">آدرس سرور یا آی‌پی (Host / IP):</label>
          <div style="position: relative;">
            <input type="text" id="proxy-host" class="custom-input" placeholder="127.0.0.1" value="127.0.0.1" lang="en" style="width: 100%; direction: ltr; font-family: Arial, sans-serif !important; font-size: 14px; padding-left: 12px; padding-right: 40px;">
            <i class="ph ph-desktop" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 18px; pointer-events: none;"></i>
          </div>
          <div style="font-size: 11.5px; color: var(--text-muted); margin-top: 5px; line-height: 1.6;">
            <i class="ph ph-info" style="color: var(--accent);"></i> نکته داکر: اگر نرم‌افزار پروکسی (v2ray / clash / warp) روی سیستم شما فعال است، مقدار <code style="direction: ltr; display: inline-block; font-family: Arial, monospace !important;">127.0.0.1</code> به صورت خودکار به <code style="direction: ltr; display: inline-block; font-family: Arial, monospace !important;">172.28.0.1</code> نگاشت می‌شود.
          </div>
        </div>

        <!-- Auth: Username & Password (Optional) -->
        <div style="background: rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px; padding: 14px; margin-bottom: 18px;">
          <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
            <i class="ph ph-lock-key"></i> احراز هویت پروکسی (اختیاری):
          </div>
          <div class="proxy-grid-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
            <div>
              <input type="text" id="proxy-username" class="custom-input" placeholder="نام کاربری (اختیاری)" style="width: 100%; font-size: 13px; direction: ltr;">
            </div>
            <div>
              <input type="password" id="proxy-password" class="custom-input" placeholder="کلمه عبور (اختیاری)" style="width: 100%; font-size: 13px; direction: ltr;">
            </div>
          </div>
        </div>

        <!-- Target platforms -->
        <div class="proxy-engine-box" style="margin-bottom: 22px; padding: 12px 14px; border-radius: 10px; background: rgba(0, 240, 255, 0.05); border: 1px solid rgba(0, 240, 255, 0.2); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
          <div style="display: flex; align-items: center; gap: 10px; flex: 1; min-width: 220px;">
            <i class="ph ph-whatsapp-logo" style="color: #25d366; font-size: 24px; flex-shrink: 0;"></i>
            <div>
              <div style="font-size: 13px; color: white; font-weight: 500;">پوشش سراسری واتساپ (WhatsApp Engine)</div>
              <div style="font-size: 11px; color: var(--text-muted); line-height: 1.5;">سشن‌ها، اتصال، دریافت QR، ارسال پیام تکی و انبوه از این پروکسی هدایت می‌شوند.</div>
            </div>
          </div>
          <span class="proxy-engine-badge" style="font-size: 11px; background: rgba(37, 211, 102, 0.15); color: #25d366; border: 1px solid rgba(37, 211, 102, 0.3); padding: 3px 10px; border-radius: 12px; font-weight: bold; white-space: nowrap;">
            پوشش کامل فعال
          </span>
        </div>

        <!-- Live Test Result Box -->
        <div id="proxy-test-result" style="display: none; margin-bottom: 18px; padding: 12px 16px; border-radius: 10px; font-size: 12.5px;"></div>

        <!-- Buttons -->
        <div class="proxy-buttons-row" style="display: flex; gap: 12px; flex-wrap: wrap;">
          <button type="button" class="glow-btn" id="btn-save-proxy" onclick="saveProxySettingsUI(this)" style="flex: 2; min-width: 160px; padding: 11px; font-size: 13px; display: flex; align-items: center; justify-content: center; gap: 7px; border-radius: 10px;">
            <i class="ph ph-floppy-disk"></i> ذخیره و اعمال آنی تنظیمات
          </button>
          <button type="button" class="glow-btn outline" id="btn-test-proxy" onclick="testProxyConnectionUI(this)" style="flex: 1; min-width: 140px; padding: 11px; font-size: 13px; display: flex; align-items: center; justify-content: center; gap: 7px; border-radius: 10px; border-color: rgba(0, 240, 255, 0.4); color: var(--accent);">
            <i class="ph ph-plugs-connected"></i> تست اتصال پروکسی
          </button>
        </div>

      </div>
    </div>
  </div>
</div>
<!-- Backup & Restore Tab -->
<div id="settings-tab-backup" style="display: none;">
  <div style="margin-bottom: 14px;">
    <h3 class="noselect" style="margin: 0 0 4px 0; font-size: 16px; display: flex; align-items: center; gap: 8px;">
      <i class="ph ph-hard-drives" style="font-size: 19px; color: var(--accent); transform: translateY(-1px);"></i>
      پشتیبان‌گیری و بازگردانی اطلاعات (Backup &amp; Restore)
    </h3>
    <p style="color: var(--text-muted); font-size: 13px; margin: 0;">
      در این بخش می‌توانید از تمام داده‌های سیستم یا بانک‌های اطلاعاتی کاوش نسخه پشتیبان تهیه کرده و در صورت نیاز آن‌ها را بازگردانی کنید.
    </p>
  </div>

  <!-- Section 1: Downloads -->
  <div style="margin-bottom: 18px;">
    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 10px; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 6px;">
      <i class="ph ph-download-simple" style="color: var(--accent); font-size: 16px;"></i>
      <h4 style="margin: 0; font-size: 14px; color: white;">دانلود فایل پشتیبان (Export)</h4>
    </div>
    <div class="backup-grid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
      <!-- Full Backup Card -->
      <div class="card backup-card" style="padding: 16px 18px; background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(0, 240, 255, 0.2); border-radius: 14px; display: flex; flex-direction: column; justify-content: space-between;">
        <div>
          <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 10px;">
            <div style="width: 42px; height: 42px; border-radius: 11px; background: rgba(0, 240, 255, 0.1); border: 1px solid rgba(0, 240, 255, 0.25); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
              <i class="ph ph-archive-box" style="font-size: 22px; color: var(--accent);"></i>
            </div>
            <div>
              <div style="display: flex; align-items: center; gap: 8px;">
                <h4 style="margin: 0; font-size: 14px; color: white;">دانلود بکاپ کامل</h4>
                <span style="font-size: 10.5px; background: rgba(0, 240, 255, 0.15); color: var(--accent); padding: 1.5px 7px; border-radius: 8px; font-weight: 500;">بسته ZIP</span>
              </div>
              <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">دیتابیس + تنظیمات + نشست‌ها</div>
            </div>
          </div>
          <p style="color: var(--text-muted); font-size: 12px; line-height: 1.6; margin: 0 0 12px 0;">
            شامل تمامی جداول دیتابیس (بانک‌های اطلاعاتی کاوش + کاربران)، ساختار کامل SQL، فایل‌های پیکربندی کاوشگرها و توکن‌های نشست فعال.
          </p>
        </div>
        <button class="glow-btn" onclick="downloadBackup('full', this)" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 7px; padding: 10px; font-size: 13px; border-radius: 10px;">
          <i class="ph ph-download-simple" style="font-size: 16px;"></i>
          دانلود بکاپ کامل
        </button>
      </div>

      <!-- Database Crawls Backup Card -->
      <div class="card backup-card" style="padding: 16px 18px; background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(74, 222, 128, 0.2); border-radius: 14px; display: flex; flex-direction: column; justify-content: space-between;">
        <div>
          <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 10px;">
            <div style="width: 42px; height: 42px; border-radius: 11px; background: rgba(74, 222, 128, 0.1); border: 1px solid rgba(74, 222, 128, 0.25); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
              <i class="ph ph-database" style="font-size: 22px; color: #4ade80;"></i>
            </div>
            <div>
              <div style="display: flex; align-items: center; gap: 8px;">
                <h4 style="margin: 0; font-size: 14px; color: white;">دانلود بکاپ از بانک‌های اطلاعاتی</h4>
                <span style="font-size: 10.5px; background: rgba(74, 222, 128, 0.15); color: #4ade80; padding: 1.5px 7px; border-radius: 8px; font-weight: 500;">فرمت JSON</span>
              </div>
              <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">آگهی‌ها + شماره‌ها + اطلاعات کاوش</div>
            </div>
          </div>
          <p style="color: var(--text-muted); font-size: 12px; line-height: 1.6; margin: 0 0 12px 0;">
            خروجی یکپارچه از کلیه داده‌های استخراج‌شده در بخش بانک اطلاعاتی (آگهی‌ها، شماره‌های تلفن، قیمت‌ها و شهرها) با حفظ ساختار داده.
          </p>
        </div>
        <button class="glow-btn outline green" onclick="downloadBackup('database', this)" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 7px; padding: 10px; font-size: 13px; border-radius: 10px;">
          <i class="ph ph-file-code" style="font-size: 16px;"></i>
          دانلود بکاپ از بانک های اطلاعاتی
        </button>
      </div>
    </div>
  </div>

  <!-- Section 2: Restores -->
  <div>
    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 10px; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 6px;">
      <i class="ph ph-arrow-counter-clockwise" style="color: #fbbf24; font-size: 16px;"></i>
      <h4 style="margin: 0; font-size: 14px; color: white;">بازگردانی فایل پشتیبان (Restore &amp; Import)</h4>
    </div>
    <div class="backup-grid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
      <!-- Restore Full Card -->
      <div class="card backup-card" style="padding: 16px 18px; background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 14px; display: flex; flex-direction: column; justify-content: space-between;">
        <div>
          <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
            <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(0, 240, 255, 0.08); border: 1px solid rgba(0, 240, 255, 0.2); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
              <i class="ph ph-arrows-clockwise" style="font-size: 20px; color: var(--accent);"></i>
            </div>
            <div>
              <h4 style="margin: 0; font-size: 14px; color: white;">بازگردانی بکاپ کامل</h4>
              <div style="font-size: 11px; color: var(--text-muted);">پشتیبانی از فایل‌های فشرده .zip</div>
            </div>
          </div>

          <div id="dropzone-restore-full" onclick="document.getElementById('input-restore-full-file').click()" style="background: rgba(0,0,0,0.25); border: 1.5px dashed rgba(0, 240, 255, 0.25); border-radius: 10px; padding: 12px; text-align: center; cursor: pointer; transition: 0.2s; margin-bottom: 10px;">
            <input accept=".zip" id="input-restore-full-file" onchange="onBackupFileSelected('full', this)" style="display: none;" type="file"/>
            <i class="ph ph-file-zip" style="font-size: 26px; color: var(--accent); display: block; margin-bottom: 4px;"></i>
            <div id="label-restore-full" style="font-size: 12px; color: var(--text-main); font-weight: 500;">
              کلیک کنید یا فایل ZIP را اینجا بکشید
            </div>
            <div id="sublabel-restore-full" style="font-size: 10.5px; color: var(--text-muted); margin-top: 2px;">adhunter_full_backup_*.zip</div>
          </div>

          <div style="display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; background: rgba(0,0,0,0.2); padding: 8px 10px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.04);">
            <label style="display: flex; align-items: center; gap: 7px; font-size: 11.5px; color: var(--text-main); cursor: pointer;">
              <input checked="" id="chk-restore-full-configs" style="accent-color: var(--accent); cursor: pointer;" type="checkbox"/>
              <span>بازیابی تنظیمات سیستم و نشست‌های فعال</span>
            </label>
            <label style="display: flex; align-items: center; gap: 7px; font-size: 11.5px; color: var(--text-muted); cursor: pointer;">
              <input id="chk-restore-full-clean" style="accent-color: #ff4d4f; cursor: pointer;" type="checkbox"/>
              <span>حذف اطلاعات فعلی بانک‌های اطلاعاتی قبل از بازگردانی</span>
            </label>
          </div>
        </div>

        <button class="glow-btn" onclick="restoreBackup('full', this)" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 7px; padding: 10px; font-size: 13px; border-radius: 10px;">
          <i class="ph ph-upload-simple" style="font-size: 16px;"></i>
          اجرای بازگردانی بکاپ کامل
        </button>
      </div>

      <!-- Restore Database Card -->
      <div class="card backup-card" style="padding: 16px 18px; background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 14px; display: flex; flex-direction: column; justify-content: space-between;">
        <div>
          <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
            <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(74, 222, 128, 0.08); border: 1px solid rgba(74, 222, 128, 0.2); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
              <i class="ph ph-cloud-arrow-up" style="font-size: 20px; color: #4ade80;"></i>
            </div>
            <div>
              <h4 style="margin: 0; font-size: 14px; color: white;">بازگردانی بانک‌های اطلاعاتی</h4>
              <div style="font-size: 11px; color: var(--text-muted);">پشتیبانی از فایل‌های .json یا .zip</div>
            </div>
          </div>

          <div id="dropzone-restore-db" onclick="document.getElementById('input-restore-db-file').click()" style="background: rgba(0,0,0,0.25); border: 1.5px dashed rgba(74, 222, 128, 0.25); border-radius: 10px; padding: 12px; text-align: center; cursor: pointer; transition: 0.2s; margin-bottom: 10px;">
            <input accept=".json,.zip" id="input-restore-db-file" onchange="onBackupFileSelected('database', this)" style="display: none;" type="file"/>
            <i class="ph ph-file-code" style="font-size: 26px; color: #4ade80; display: block; margin-bottom: 4px;"></i>
            <div id="label-restore-db" style="font-size: 12px; color: var(--text-main); font-weight: 500;">
              کلیک کنید یا فایل JSON / ZIP را اینجا بکشید
            </div>
            <div id="sublabel-restore-db" style="font-size: 10.5px; color: var(--text-muted); margin-top: 2px;">adhunter_database_backup_*.json</div>
          </div>

          <div style="display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; background: rgba(0,0,0,0.2); padding: 8px 10px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.04);">
            <label style="display: flex; align-items: center; gap: 7px; font-size: 11.5px; color: var(--text-muted); cursor: pointer;">
              <input id="chk-restore-db-clean" style="accent-color: #ff4d4f; cursor: pointer;" type="checkbox"/>
              <span>حذف داده‌های قبلی قبل از بازگردانی (پیش‌فرض: افزودن به داده‌ها)</span>
            </label>
          </div>
        </div>

        <button class="glow-btn outline green" onclick="restoreBackup('database', this)" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 7px; padding: 10px; font-size: 13px; border-radius: 10px;">
          <i class="ph ph-upload-simple" style="font-size: 16px;"></i>
          اجرای بازگردانی بانک اطلاعاتی
        </button>
      </div>
    </div>
  </div>
</div>
</div>
</div>
</div></main>
<script src="assets/script.js?v=<?= time() ?>"></script>
<!-- Import Database Modal -->
<div class="modal-overlay" id="import-db-modal" onclick="if(event.target === this) closeImportDatabaseModal()" style="display: none;">
  <div class="modal-box" style="max-width: 480px; width: 92%;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
      <h3 style="margin: 0; font-size: 16px; color: var(--accent); display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-cloud-arrow-up" style="font-size: 22px;"></i> بارگزاری بانک اطلاعاتی جدید (JSON)
      </h3>
      <i class="ph ph-x" style="cursor: pointer; font-size: 20px; color: var(--text-muted);" onclick="closeImportDatabaseModal()"></i>
    </div>

    <!-- Dropzone -->
    <div id="dropzone-import-json" onclick="document.getElementById('input-import-json-file').click()" style="background: rgba(0,0,0,0.3); border: 2px dashed rgba(0, 240, 255, 0.25); border-radius: 12px; padding: 20px; text-align: center; cursor: pointer; transition: 0.2s; margin-bottom: 16px;">
      <input type="file" id="input-import-json-file" accept=".json" style="display: none;" onchange="onImportJsonSelected(this)">
      <i class="ph ph-file-code" style="font-size: 32px; color: var(--accent); display: block; margin-bottom: 6px;"></i>
      <div id="label-import-json" style="font-size: 13px; color: var(--text-main); font-weight: 500;">
        کلیک کنید یا فایل JSON را اینجا بکشید
      </div>
      <div id="sublabel-import-json" style="font-size: 11px; color: var(--text-muted); margin-top: 3px;">فایل‌های استخراج‌شده آگهی‌ها (*.json)</div>
    </div>

    <!-- Detected records badge -->
    <div id="import-detected-info" style="display: none; margin-bottom: 15px; padding: 10px 14px; border-radius: 8px; background: rgba(74, 222, 128, 0.1); border: 1px solid rgba(74, 222, 128, 0.25); color: #4ade80; font-size: 12px; display: flex; align-items: center; gap: 8px;">
      <i class="ph ph-check-circle" style="font-size: 18px;"></i>
      <span id="import-detected-text">اطلاعات شناسایی شد</span>
    </div>

    <!-- Form Fields -->
    <div style="margin-bottom: 14px;">
      <label style="display: block; font-size: 12px; color: var(--text-muted); margin-bottom: 6px;">نام / عنوان بانک اطلاعاتی:</label>
      <input type="text" id="input-import-topic" class="custom-input" placeholder="مثال: فروشندگان لپ‌تاپ مشهد" style="width: 100%; font-size: 13px;">
    </div>

    <div style="margin-bottom: 20px;">
      <label style="display: block; font-size: 12px; color: var(--text-muted); margin-bottom: 6px;">پلتفرم منبع:</label>
      <select id="select-import-platform" class="custom-input custom-select" style="width: 100%; font-size: 13px;">
        <option value="دیوار">دیوار</option>
        <option value="شیپور">شیپور</option>
        <option value="سفارشی">سفارشی / فایل خارجی</option>
      </select>
    </div>

    <div style="display: flex; gap: 10px;">
      <button class="glow-btn" id="btn-submit-import" onclick="submitImportDatabase(this)" style="flex: 1; padding: 11px; font-size: 13px; display: flex; align-items: center; justify-content: center; gap: 6px;">
        <i class="ph ph-upload-simple"></i> بارگزاری و ثبت بانک
      </button>
      <button class="glow-btn outline" onclick="closeImportDatabaseModal()" style="width: 90px; padding: 11px; font-size: 13px;">
        انصراف
      </button>
    </div>
  </div>
</div>

<!-- Merge Databases Modal -->
<div class="modal-overlay" id="merge-db-modal" onclick="if(event.target === this) closeMergeDatabasesModal()" style="display: none;">
  <div class="modal-box" style="max-width: 520px; width: 94%; max-height: 88vh; display: flex; flex-direction: column; padding: 22px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-shrink: 0;">
      <h3 style="margin: 0; font-size: 16px; color: #a855f7; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-git-merge" style="font-size: 22px;"></i> ترکیب و تجمیع بانک‌های اطلاعاتی
      </h3>
      <i class="ph ph-x" style="cursor: pointer; font-size: 20px; color: var(--text-muted);" onclick="closeMergeDatabasesModal()"></i>
    </div>

    <p style="color: var(--text-muted); font-size: 12px; margin: 0 0 12px 0; line-height: 1.5; flex-shrink: 0;">
      بانک‌های اطلاعاتی مورد نظر خود را انتخاب کرده و یک نام دلخواه برای بانک تجمیعی جدید وارد کنید:
    </p>

    <!-- Selection Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-shrink: 0; font-size: 12px;">
      <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; color: var(--text-main);">
        <input type="checkbox" id="chk-merge-select-all" onchange="toggleSelectAllMerge(this)" style="accent-color: #a855f7; cursor: pointer;">
        <span>انتخاب همه</span>
      </label>
      <span id="merge-selection-count" style="color: var(--accent); font-weight: bold;">۰ بانک انتخاب شده</span>
    </div>

    <!-- Scrollable Crawls List -->
    <div id="merge-db-list-container" style="flex: 1; overflow-y: auto; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.06); border-radius: 10px; padding: 8px; min-height: 140px; max-height: 220px; display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px;">
      <p style="color: var(--text-muted); font-size: 12px; text-align: center; margin: 20px 0;">در حال دریافت لیست بانک‌ها...</p>
    </div>

    <!-- Form Inputs (Fixed at bottom) -->
    <div style="flex-shrink: 0;">
      <div style="margin-bottom: 12px;">
        <label style="display: block; font-size: 12px; color: var(--text-muted); margin-bottom: 5px;">نام بانک اطلاعاتی جدید:</label>
        <input type="text" id="input-merge-new-topic" class="custom-input" placeholder="مثال: بانک تجمیعی لوازم و قطعات" style="width: 100%; font-size: 13px;">
      </div>

      <div style="margin-bottom: 14px; background: rgba(0,0,0,0.2); padding: 8px 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.04);">
        <label style="display: flex; align-items: center; gap: 8px; font-size: 12px; color: #4ade80; cursor: pointer;">
          <input type="checkbox" id="chk-merge-dedup" checked style="accent-color: #4ade80; cursor: pointer; width: 15px; height: 15px;">
          <span>حذف شماره‌های تکراری و تداخل‌ها در بانک جدید (پیشنهادی)</span>
        </label>
      </div>

      <div style="display: flex; gap: 10px;">
        <button class="glow-btn purple" id="btn-submit-merge" onclick="submitMergeDatabases(this)" style="flex: 1; padding: 10px; font-size: 13px; display: flex; align-items: center; justify-content: center; gap: 6px;">
          <i class="ph ph-git-merge"></i> ساخت بانک ترکیبی جدید
        </button>
        <button class="glow-btn outline" onclick="closeMergeDatabasesModal()" style="width: 85px; padding: 10px; font-size: 13px;">
          انصراف
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Custom Alert Modal -->
<div id="custom-alert-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(5, 5, 16, 0.85); backdrop-filter: blur(10px); z-index: 9999; align-items: center; justify-content: center;">
<div style="background: linear-gradient(145deg, rgba(20, 25, 40, 0.9), rgba(10, 15, 25, 0.9)); border: 1px solid rgba(0, 240, 255, 0.2); border-radius: 20px; width: 90%; max-width: 380px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5), 0 0 30px rgba(0, 240, 255, 0.1), inset 0 0 20px rgba(0, 240, 255, 0.02); overflow: hidden; animation: alertPop 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
<!-- Header (Top Left LTR) -->
<div style="direction: ltr; background: rgba(0, 0, 0, 0.3); padding: 12px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); display: flex; align-items: center; gap: 10px;">
<i class="ph ph-shield-check" style="color: var(--accent); font-size: 18px;"></i>
<h3 class="noselect" style="margin: 0; color: #fff; font-size: 13px; font-family: 'Courier New', Courier, monospace; letter-spacing: 1px; font-weight: bold;">SIMORIX ADHUNTER</h3>
</div>
<!-- Body -->
<div id="custom-alert-msg" style="padding: 40px 25px; color: #e2e8f0; font-size: 15px; line-height: 1.8; text-align: center; direction: rtl;">
</div>
<!-- Footer (Full width button) -->
<div style="padding: 0 20px 20px 20px;">
<button class="glow-btn" onclick="closeCustomAlert()" style="width: 100%; padding: 14px; border-radius: 12px; font-size: 15px; font-weight: bold; display: flex; justify-content: center; align-items: center; gap: 8px;">
          متوجه شدم
        </button>
</div>
</div>
</div>

<!-- Password Change Modal -->
<div class="modal-overlay" id="password-modal">
<div class="modal-box">
<h3 style="margin-top: 0; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
<i class="ph ph-key" style="color: var(--accent); font-size: 24px;"></i> تغییر رمز عبور
      </h3>
<div style="margin-bottom: 15px;">
<label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">رمز عبور فعلی</label>
<input class="custom-input" id="input-curr-pwd" style="width: 100%; direction: ltr;" type="password"/>
</div>
<div style="margin-bottom: 25px;">
<label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">رمز عبور جدید</label>
<input class="custom-input" id="input-new-pwd" style="width: 100%; direction: ltr;" type="password"/>
</div>
<div style="display: flex; gap: 15px; margin-top: 10px;">
<button class="glow-btn" onclick="submitPasswordChange(this)" style="flex: 1;">ذخیره تغییرات</button>
<button class="glow-btn outline" onclick="closePasswordModal()" style="flex: 1;">انصراف</button>
</div>
</div>
</div>
<!-- Custom Confirm Modal -->
<div id="custom-confirm-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(5, 5, 16, 0.85); backdrop-filter: blur(10px); z-index: 10000; align-items: center; justify-content: center;">
<div id="custom-confirm-card" style="background: linear-gradient(145deg, rgba(30, 20, 20, 0.95), rgba(15, 10, 15, 0.95)); border: 1px solid rgba(255, 77, 79, 0.3); border-radius: 20px; width: 90%; max-width: 380px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5), 0 0 30px rgba(255, 77, 79, 0.15); overflow: hidden; animation: alertPop 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); transition: 0.3s;">
<div style="direction: ltr; background: rgba(0, 0, 0, 0.3); padding: 12px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); display: flex; align-items: center; gap: 10px;">
<i id="custom-confirm-header-icon" class="ph ph-warning" style="color: #ff4d4f; font-size: 18px;"></i>
<h3 id="custom-confirm-header-title" class="noselect" style="margin: 0; color: #fff; font-size: 13px; font-family: 'Courier New', Courier, monospace; letter-spacing: 1px; font-weight: bold;">SYSTEM WARNING</h3>
</div>
<div style="padding: 25px 20px; text-align: center;">
<div id="custom-confirm-icon-wrapper" style="width: 60px; height: 60px; border-radius: 50%; background: rgba(255, 77, 79, 0.1); border: 1px solid rgba(255, 77, 79, 0.25); display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; transition: 0.3s;">
<i id="custom-confirm-icon" class="ph ph-trash" style="color: #ff4d4f; font-size: 30px; transition: 0.3s;"></i>
</div>
<p id="custom-confirm-msg" style="color: rgba(255, 255, 255, 0.9); font-size: 14.5px; font-weight: 500; line-height: 1.6; margin: 0 0 25px 0;">پیام تایید</p>
<div style="display: flex; gap: 10px;">
<button id="custom-confirm-btn-cancel" class="glow-btn outline" onclick="closeCustomConfirm(false)" style="flex: 1; border-color: rgba(255,255,255,0.2); color: white;">انصراف</button>
<button id="custom-confirm-btn-ok" class="glow-btn" onclick="closeCustomConfirm(true)" style="flex: 1;">حذف کن</button>
</div>
</div>
</div>
</div>
<!-- Toast Container -->
<div id="toast-container" style="position: fixed; top: 15px; right: 120px; z-index: 9999; display: flex; flex-direction: column; gap: 10px; pointer-events: none;"></div>
<!-- CSV Preview Modal -->
<div class="modal-overlay" id="csv-preview-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(5, 5, 16, 0.85); backdrop-filter: blur(10px); z-index: 10000; align-items: center; justify-content: center;">
<div class="modal-box" style="background: rgba(18, 23, 33, 0.95); border: 1px solid var(--card-border); border-radius: 12px; width: 98%; max-width: none; height: 95vh; display: flex; flex-direction: column; padding: 25px;">
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
<h3 style="margin: 0; color: var(--accent); display: flex; align-items: center; gap: 8px;"><i class="ph ph-table"></i> پیش‌نمایش اطلاعات</h3>
<i class="ph ph-x" style="cursor: pointer; font-size: 20px; color: var(--text-muted);" onclick="document.getElementById('csv-preview-modal').style.display='none'; document.getElementById('csv-preview-modal').classList.remove('show');"></i>
</div>
<div id="csv-preview-content" style="flex: 1; overflow: auto; background: rgba(0,0,0,0.3); border-radius: 8px; border: 1px solid rgba(255,255,255,0.05); padding: 0;">
</div>
</div>
</div>

<div id="mobile-sidebar-backdrop" onclick="toggleMobileSidebar()" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100vh; background: rgba(0,0,0,0.5); z-index: 999; backdrop-filter: blur(2px); transition: opacity 0.3s; opacity: 0;"></div>
</body>
</html>
