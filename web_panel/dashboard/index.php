<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: /login.php");
    exit();
}
?>


<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>Simorix AdHunter</title>
  <link rel="stylesheet" href="assets/style.css?v=1791103211?v=1790412571">
  <!-- Icons -->
  <link rel="stylesheet" href="assets/vendor/css/phosphor-regular.css">
    <link rel="stylesheet" href="assets/vendor/css/phosphor-fill.css">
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
  <aside class="sidebar">
    <div class="logo">
      <img src="assets/logo.svg" width="45" height="45" alt="Logo">
      <span class="logo-text">AdHunter</span>
    </div>
    <div class="nav-item active" onclick="switchView('view-dashboard', this)"><i class="ph ph-house"></i> <span class="nav-text">داشبورد</span></div>
    <div class="nav-item" onclick="switchView('view-crawler', this)"><i class="ph ph-magnifying-glass"></i> <span class="nav-text">کرالر</span></div>
    <div class="nav-item" onclick="switchView('view-sender', this)"><i class="ph ph-paper-plane-right"></i> <span class="nav-text">ارسال پیام</span></div>
    
    <div style="flex: 1;"></div>
    <div class="nav-item" onclick="switchView('view-settings', this)"><i class="ph ph-gear"></i> <span class="nav-text">تنظیمات</span></div>
  </aside>

  <!-- Main Content -->
  <main class="main-content">
    
    <!-- Top Bar -->
    <header class="top-bar" style="display: grid; grid-template-columns: 1fr auto 1fr; align-items: center;">
      <!-- Empty space to keep grid balanced -->
      <div></div>
      
      <!-- Center -->
      <div class="search-bar" style="min-width: 350px; position: relative; overflow: visible;">
        <i class="ph ph-magnifying-glass"></i>
        <input type="text" id="global-search" placeholder="جستجو..." oninput="handleGlobalSearch()" onfocus="handleGlobalSearch()" autocomplete="off">
        
        <!-- Search Suggestions Dropdown -->
        <div id="search-suggestions" class="dropdown-menu" style="display: flex; position: absolute; top: 120%; left: 0; right: 0; background: rgba(18, 23, 33, 0.95); border: 1px solid var(--card-border); border-radius: 12px; max-height: 300px; overflow-y: auto; flex-direction: column; box-shadow: 0 10px 30px rgba(0,0,0,0.5); backdrop-filter: blur(10px); z-index: 1000; padding: 5px;">
        </div>
      </div>
      
      <!-- Left (Actions) -->
      <div class="top-actions" style="justify-content: flex-end;">
                <div style="position: relative;" id="notif-dropdown-container">
          <div class="icon-btn" onclick="toggleNotifMenu()" style="position: relative;">
            <i class="ph ph-bell"></i>
            <span id="notif-badge" style="display: none; position: absolute; top: 0; right: 0; background: #ff4d4f; color: white; font-size: 10px; font-weight: bold; border-radius: 50%; width: 15px; height: 15px; align-items: center; justify-content: center; transform: translate(20%, -20%);">0</span>
          </div>
          
          <div id="notif-menu" class="dropdown-menu" style="display: flex; position: absolute; left: 0; top: 120%; background: rgba(18, 23, 33, 0.95); border: 1px solid var(--card-border); border-radius: 12px; width: 320px; max-height: 350px; padding: 0; box-shadow: 0 10px 30px rgba(0,0,0,0.5); z-index: 100; flex-direction: column; backdrop-filter: blur(10px); overflow: hidden;">
            <div style="padding: 12px 15px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.2);">
              <span style="font-size: 13px; font-weight: bold; color: white;">اعلانات</span>
              <span style="font-size: 11px; color: var(--accent); cursor: pointer;" onclick="clearAllNotifs()">پاکسازی همه</span>
            </div>
            <div id="notif-list" style="overflow-y: auto; max-height: 300px; padding: 10px; display: flex; flex-direction: column; gap: 8px;">
              <div id="empty-notif" style="color: var(--text-muted); font-size: 12px; text-align: center; padding: 20px 0;">هیچ اعلانی ندارید</div>
            </div>
          </div>
        </div>
        <div style="position: relative;" id="profile-dropdown-container">
          <div class="icon-btn" onclick="toggleProfileMenu()"><i class="ph ph-user"></i></div>
          
          <div id="profile-menu" class="dropdown-menu" style="position: absolute; left: 0; top: 120%; background: rgba(18, 23, 33, 0.95); border: 1px solid var(--card-border); border-radius: 12px; width: 200px; padding: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); z-index: 100; flex-direction: column; gap: 5px; backdrop-filter: blur(10px);">
            
            <div class="profile-menu-item" onclick="alert('اشتراک شما: فعال (نسخه پایه)')">
              <i class="ph ph-crown" style="font-size: 16px;"></i> وضعیت اشتراک
            </div>
            
            <div class="profile-menu-item" onclick="openPasswordModal()">
              <i class="ph ph-key" style="font-size: 16px;"></i> تغییر رمز عبور
            </div>
            
            <div class="profile-menu-item" onclick="alert('ارتباط با پشتیبانی تلگرام: @simorix')">
              <i class="ph ph-headset" style="font-size: 16px;"></i> پشتیبانی
            </div>
            
            <div style="height: 1px; background: rgba(255,255,255,0.1); margin: 5px 0;"></div>
            
            <div class="profile-menu-item" style="color: #ff4d4f;" onclick="window.location.href='/logout.php'">
              <i class="ph ph-sign-out" style="font-size: 16px;"></i> خروج از حساب
            </div>
            
          </div>
        </div>
      </div>
    </header>

    <!-- Dashboard Grid -->
    <div id="view-dashboard" class="page-view active" style="overflow-y: auto; padding-right: 5px; padding-left: 15px;">
      
      <!-- Stats Row -->
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 25px;">
    
    <div class="card" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 25px; text-align: center;">
      <div style="background: rgba(0, 240, 255, 0.1); width: 55px; height: 55px; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: var(--accent); margin-bottom: 15px;">
        <i class="ph ph-database" style="font-size: 28px;"></i>
      </div>
      <div>
        <div style="color: var(--text-muted); font-size: 13px; margin-bottom: 8px;">کل آگهی‌های کرال شده</div>
        <div style="font-size: 24px; font-weight: bold; color: white; font-family: sans-serif;" id="stat-total-ads">0</div>
      </div>
    </div>

    <div class="card" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 25px; text-align: center;">
      <div style="background: rgba(74, 222, 128, 0.1); width: 55px; height: 55px; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: #4ade80; margin-bottom: 15px;">
        <i class="ph ph-phone" style="font-size: 28px;"></i>
      </div>
      <div>
        <div style="color: var(--text-muted); font-size: 13px; margin-bottom: 8px;">شماره‌های استخراج شده</div>
        <div style="font-size: 24px; font-weight: bold; color: white; font-family: sans-serif;" id="stat-total-phones">0</div>
      </div>
    </div>

    <div class="card" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 25px; text-align: center;">
      <div style="background: rgba(168, 85, 247, 0.1); width: 55px; height: 55px; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: #a855f7; margin-bottom: 15px;">
        <i class="ph ph-activity" style="font-size: 28px;"></i>
      </div>
      <div>
        <div style="color: var(--text-muted); font-size: 13px; margin-bottom: 8px;">تسک‌های فعال پس‌زمینه</div>
        <div style="font-size: 24px; font-weight: bold; color: white; font-family: sans-serif;" id="stat-active-tasks">0</div>
      </div>
    </div>

    <div class="card" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 25px; text-align: center; border-color: rgba(74, 222, 128, 0.3); box-shadow: 0 0 20px rgba(74, 222, 128, 0.05);" id="stat-token-card">
      <div style="background: rgba(74, 222, 128, 0.1); width: 55px; height: 55px; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: #4ade80; margin-bottom: 15px;" id="stat-token-icon-bg">
        <i class="ph ph-shield-check" style="font-size: 28px;" id="stat-token-icon"></i>
      </div>
      <div>
        <div style="color: var(--text-muted); font-size: 13px; margin-bottom: 8px;">وضعیت نشست‌ها</div>
        <div style="font-size: 15px; font-weight: bold; color: #4ade80;" id="stat-token-text">در حال بررسی...</div>
      </div>
    </div>

  </div>

  <!-- Middle Row (Chart & Quick Actions) -->
      <div style="display: grid; grid-template-columns: 2.5fr 1fr; gap: 20px; margin-bottom: 25px;">
        
        <!-- Chart -->
        <div class="card" style="padding: 15px 20px;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
            <div style="font-weight: bold; font-size: 16px; color: white;">نمودار فعالیت (داده‌های جمع‌آوری شده)</div>
          </div>
          <div id="dashboard-activity-chart" style="height: 250px; width: 100%;"></div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card" style="padding: 25px; display: flex; flex-direction: column;">
          <div style="font-weight: bold; font-size: 16px; color: white; margin-bottom: 25px;">عملیات سریع</div>
          
          <button class="glow-btn" style="margin-bottom: 15px; width: 100%; padding: 15px; display: flex; align-items: center; justify-content: center; gap: 10px; font-size: 14px;" onclick="dashboardGotoNewCrawl()">
            <i class="ph ph-magnifying-glass-plus" style="font-size: 20px;"></i> اجرای کرال جدید
          </button>
          
          <button class="glow-btn purple" style="margin-bottom: 15px; width: 100%; padding: 15px; display: flex; align-items: center; justify-content: center; gap: 10px; font-size: 14px;" onclick="switchView('view-sender', document.querySelectorAll('.sidebar .nav-item')[2])">
            <i class="ph ph-paper-plane-tilt" style="font-size: 20px;"></i> اجرای کمپین ارسال پیام
          </button>
          
          <button class="glow-btn outline" style="margin-bottom: auto; width: 100%; padding: 15px; display: flex; align-items: center; justify-content: center; gap: 10px; font-size: 14px;" onclick="dashboardGotoSessions()">
            <i class="ph ph-key" style="font-size: 20px;"></i> مدیریت نشست‌ها
          </button>

          <div style="background: rgba(255,255,255,0.02); border-radius: 12px; padding: 15px; text-align: center; border: 1px dashed rgba(255,255,255,0.1); margin-top: 15px;">
            <div style="font-size: 12px; color: var(--text-muted); line-height: 1.6;">نسخه پنل: <span style="color: white; font-weight: bold;">AdHunter v2.0</span><br>وضعیت سرور: <span style="color: #4ade80; font-weight: bold;">آنلاین</span></div>
          </div>
        </div>
        
      </div>
      
      <!-- Bottom Row: Recent History -->
      <div class="card" style="padding: 15px 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
          <div style="font-weight: bold; font-size: 16px; color: white;">تاریخچه اخیر کرال‌ها</div>
          <div style="font-size: 13px; color: var(--accent); cursor: pointer; display: flex; align-items: center; gap: 5px;" onclick="switchView('view-crawler', document.querySelector('[onclick=\'switchView(\'view-crawler\', this)\']')); switchCrawlerTab('all-crawls', document.getElementById('nav-all-crawls'));">مشاهده همه <i class="ph ph-arrow-left"></i></div>
        </div>
        <div id="dashboard-recent-crawls" style="display: flex; flex-direction: column; gap: 10px;">
          <div style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px;">در حال دریافت اطلاعات...</div>
        </div>
      </div>

    </div>

        <!-- Crawler Page View -->
    <div id="view-crawler" class="page-view" style="display: none; height: 100%;">
      <div style="display: flex; height: 100%; gap: 20px; overflow: hidden; min-height: 0;">
        
        <!-- Inner Sidebar -->
        <div class="card" style="width: 250px; flex-shrink: 0; padding: 20px;">
          <h3 class="noselect" style="margin-top: 0; margin-bottom: 12px; font-size: 16px; color: var(--accent);">منوی کرالر</h3>
          <div style="display: flex; flex-direction: column; gap: 10px;">
            <div class="inner-nav-item active" onclick="switchCrawlerTab('new-crawl', this)">کرال جدید</div>
            <div class="inner-nav-item" id="nav-running-crawls" onclick="switchCrawlerTab('running-crawls', this)">کرال‌های در حال انجام</div>
            <div class="inner-nav-item" onclick="switchCrawlerTab('all-crawls', this)">کرال‌های انجام شده</div>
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
                    <select dir="rtl" class="custom-select" id="crawler-platform" autocomplete="off" onchange="showCrawlerForm()" style="padding-right: 45px;">
                      <option value="" disabled selected hidden>انتخاب کنید</option>
                      <option value="divar">دیوار</option>
                    </select>
                  </div>
                </div>
                
                <div id="divar-form" style="display: none;">
                  <label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 10px; text-align: right;">کلیدواژه جستجو:</label>
                  <div style="position: relative; margin-bottom: 20px;">
                    <i class="ph ph-magnifying-glass" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px;"></i>
                    <input type="text" id="divar-keyword" class="custom-input" autocomplete="off" placeholder="مثلاً: خودرو، لپ‌تاپ..." style="padding-right: 45px;">
                  </div>
                  
                  <label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 10px; text-align: right;">شهر:</label>
                  <div style="position: relative; margin-bottom: 20px;">
                    <i class="ph ph-map-pin" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px;"></i>
                    <select dir="rtl" id="divar-city" class="custom-input" style="padding-right: 45px; cursor: pointer; appearance: none;">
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
                  
                  <label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 10px; text-align: right;">تعداد صفحات بررسی (عمق کرال):</label>
                  <div style="position: relative;">
                    <i class="ph ph-stack" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); font-size: 20px;"></i>
                    <input type="number" id="divar-pages" class="custom-input" autocomplete="off" placeholder="مثال: 1" value="1" min="1" lang="en" style="font-family: Arial, sans-serif !important; padding-right: 45px; padding-left: 90px; direction: ltr; text-align: center;">
                    
                    <div style="position: absolute; left: 5px; top: 50%; transform: translateY(-50%); display: flex; gap: 5px;">
                      <button type="button" class="glow-btn outline" style="padding: 0; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; font-size: 16px; margin: 0; border-radius: 8px;" onclick="adjustPages(-1)">
                        <i class="ph ph-minus"></i>
                      </button>
                      <button type="button" class="glow-btn outline" style="padding: 0; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; font-size: 16px; margin: 0; border-radius: 8px;" onclick="adjustPages(1)">
                        <i class="ph ph-plus"></i>
                      </button>
                    </div>
                  </div>

                  <button class="glow-btn" style="margin-top: 30px; width: 100%; padding: 15px; font-size: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center; gap: 10px;" onclick="startDivarCrawler()">
                    <i class="ph ph-rocket-launch" style="font-size: 20px;"></i>
                    شروع عملیات کرال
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
                لیست کرال‌های انجام شده
              </h3>
              <button class="glow-btn outline" style="padding: 8px 15px; font-size: 13px;" onclick="loadCompletedCrawls()">
                <i class="ph ph-arrows-clockwise"></i> بروزرسانی
              </button>
            </div>
            
            <div id="completed-crawls-container" style="display: grid; grid-template-columns: 1fr; gap: 15px;">
              <p style="color: var(--text-muted); font-size: 14px;">در حال بارگذاری...</p>
            </div>
          </div>

          <!-- Tab: Running Crawls -->
          <div id="tab-running-crawls" style="display: none; height: 100%;">
            <div style="display: flex; height: 100%; gap: 20px; overflow: hidden; min-height: 0;">
              
              <!-- Active Tasks List -->
              <div style="width: 250px; flex-shrink: 0; background: rgba(18, 23, 33, 0.5); border: 1px solid var(--card-border); border-radius: 12px; padding: 15px; overflow-y: auto;">
                <div style="display: flex; align-items: center; gap: 8px; border-bottom: 1px solid var(--card-border); padding-bottom: 10px; margin-bottom: 15px;">
                  <i id="running-tasks-spinner" class="ph ph-spinner-gap" style="color: var(--accent); font-size: 18px;"></i>
                  <h3 class="noselect" style="margin: 0; font-size: 14px;">تسک‌های فعال</h3>
                </div>
                <div id="active-tasks-list" style="display: flex; flex-direction: column; gap: 10px;">
                  <p id="no-tasks-msg" style="color: var(--text-muted); font-size: 13px; text-align: center; margin: 20px 0;">هیچ پردازشی فعال نیست.</p>
                  <!-- Tasks will be injected here via JS -->
                </div>
              </div>
              
              <!-- Terminal Logs -->
              <div style="flex: 1; display: flex; flex-direction: column;">
                <h3 class="noselect" style="margin-top: 0; font-size: 15px; margin-bottom: 15px; color: var(--accent); display: flex; align-items: center; gap: 8px;">
                  <i class="ph ph-terminal-window" style="font-size: 18px; transform: translateY(-1px);"></i>
                  لاگ‌های زنده: <span id="current-task-name" style="color: white; font-weight: normal; margin-right: 5px;">هیچکدام</span>
                </h3>
                <div class="terminal-box" id="crawler-logs" style="flex: 1; margin: 0; overflow-y: auto; height: 0; min-height: 0;">
                  <div style="color: var(--text-muted);">برای مشاهده لاگ‌ها، یک تسک را از لیست انتخاب کنید.</div>
                </div>
              </div>
              
            </div>
          </div>
          
        </div>
      </div>
    </div>
  
      
      <!-- view-sender -->
      <div id="view-sender" class="page-view" style="display: none; flex: 1; min-height: 0; flex-direction: column;">
        <div style="display: flex; gap: 20px; flex: 1; min-height: 0;">
          
          <!-- Configuration Area (Right Box in RTL) -->
          <div class="card" style="flex: 1; display: flex; flex-direction: column; padding: 25px; margin: 0;">
            <h2 class="noselect" style="margin-top: 0; margin-bottom: 5px; color: var(--text-main); font-size: 20px;">بخش ارسال پیام</h2>
            <p style="color: var(--text-muted); font-size: 13px; margin-top: 0; margin-bottom: 25px;">مدیریت و ارسال پیام انبوه به کاربران استخراج شده</p>
            
            <div style="flex: 1; display: flex; flex-direction: column; overflow-y: auto; padding-right: 5px;">
              <h3 class="noselect" style="margin-top: 0; margin-bottom: 12px; font-size: 15px; color: var(--accent); display: flex; align-items: center; gap: 8px;"><i class="ph ph-target" style="font-size: 18px; transform: translateY(-1px);"></i> تنظیمات گیرندگان</h3>
              
              <label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 5px;">منبع شماره‌ها:</label>
              <select id="sender-source-type" class="custom-select" dir="rtl" style="margin-bottom: 15px;" onchange="toggleSenderSource()">
                <option value="crawl">از لیست کرال‌های قبلی</option>
                <option value="manual">وارد کردن دستی شماره‌ها</option>
              </select>

              <div id="sender-source-crawl">
                <label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 5px;">انتخاب کرال:</label>
                <select id="sender-crawl-list" class="custom-select" dir="rtl" style="margin-bottom: 15px;">
                  <option value="">در حال بارگذاری...</option>
                </select>
              </div>

              <div id="sender-source-manual" style="display: none;">
                <label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 5px;">شماره‌ها (هر خط یک شماره):</label>
                <textarea id="sender-manual-numbers" class="custom-input" placeholder="09123456789&#10;09351112233" style="margin-bottom: 15px; direction: ltr; text-align: left; resize: none; height: 100px; overflow-y: auto; font-family: monospace; color: #4ade80;"></textarea>
              </div>

              <label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 5px;">پلتفرم ارسال:</label>
              <select id="sender-platform" class="custom-select" dir="rtl" style="margin-bottom: 25px;">
                <option value="bale" selected>بله</option>
                <option value="rubika">روبیکا</option>
              </select>

              <h3 class="noselect" style="margin-top: 0; margin-bottom: 12px; font-size: 15px; color: var(--accent); display: flex; align-items: center; gap: 8px;"><i class="ph ph-text-aa" style="font-size: 18px;"></i> متن پیام</h3>
              
              <label class="noselect" style="display: block; color: var(--text-main); font-size: 14px; margin-bottom: 5px;">متن پیام خود را بنویسید:</label>
              <textarea id="sender-message" class="custom-input" rows="6" placeholder="سلام، وقت بخیر..." style="flex: 1; resize: none; font-family: inherit; line-height: 1.6; min-height: 100px; overflow-y: auto;"></textarea>
            </div>
            
            <div style="margin-top: 20px;">
              <button class="glow-btn" style="width: 100%; display: flex; justify-content: center; align-items: center; gap: 8px; font-size: 15px; padding: 12px;" onclick="startSending()">
                <i class="ph ph-paper-plane-right" style="font-size: 18px;"></i> شروع ارسال پیام
              </button>
            </div>
          </div>

          <!-- Logs / Progress Area -->
          <div style="flex: 1; display: flex; flex-direction: column; background: rgba(0,0,0,0.3); border-radius: 16px; border: 1px solid var(--card-border); overflow: hidden;">
            <div style="padding: 15px 20px; background: rgba(0,0,0,0.4); border-bottom: 1px solid var(--card-border); display: flex; justify-content: space-between; align-items: center;">
              <span class="noselect" style="font-size: 14px; color: var(--text-main); font-weight: bold; display: flex; align-items: center; gap: 8px;"><i class="ph ph-terminal" style="font-size: 16px; transform: translateY(-1px);"></i> وضعیت ارسال</span>
              <span id="sender-status-badge" style="font-size: 12px; background: rgba(255,255,255,0.1); padding: 4px 10px; border-radius: 20px; color: var(--text-muted);">آماده کار</span>
            </div>
            
            <div id="sender-logs" class="terminal-box" style="flex: 1; margin: 0; border: none; border-radius: 0; background: transparent; overflow-y: auto;">
              <div style="color: var(--text-muted);">> سیستم ارسال پیام آماده است...</div>
            </div>
            
            <div style="padding: 15px 20px; background: rgba(0,0,0,0.4); border-top: 1px solid var(--card-border); display: flex; gap: 15px; font-size: 13px;">
              <div style="color: var(--text-muted);">مجموع: <strong id="sender-stat-total" style="color: white;">0</strong></div>
              <div style="color: #4ade80;">موفق: <strong id="sender-stat-success">0</strong></div>
              <div style="color: #ff4d4f;">خطا: <strong id="sender-stat-fail">0</strong></div>
            </div>
          </div>

        </div>
      </div>
      <!-- view-settings -->
      <div id="view-settings" class="page-view" style="display: none; height: 100%;">
        <div style="display: flex; height: 100%; gap: 20px; overflow: hidden; min-height: 0;">
          
          <!-- Settings Inner Sidebar -->
          <div style="width: 250px; flex-shrink: 0; background: rgba(18, 23, 33, 0.5); border: 1px solid var(--card-border); border-radius: 12px; padding: 20px;">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 25px;">
              <i class="ph ph-gear" style="color: var(--accent); font-size: 22px;"></i>
              <h3 class="noselect" style="margin: 0; font-size: 16px;">تنظیمات سیستم</h3>
            </div>
            
            <div style="display: flex; flex-direction: column; gap: 10px;">
              <div class="inner-nav-item" id="nav-settings-crawler" onclick="switchSettingsTab('crawler')">پیکربندی کرالرها</div>
              <div class="inner-nav-item" id="nav-settings-platforms" onclick="switchSettingsTab('platforms')">پیکربندی پلتفرم‌ها</div>
              <div class="inner-nav-item active" id="nav-settings-sessions" onclick="switchSettingsTab('sessions')">نشست‌ها (Sessions)</div>
              <div class="inner-nav-item" style="opacity: 0.5; cursor: not-allowed;">مدیریت پروکسی‌ها (به زودی)</div>
            </div>
          </div>
          
          <!-- Settings Main Area -->
          <div style="flex: 1; display: flex; flex-direction: column; overflow-y: auto;">
            
            <!-- Crawler Settings Tab -->
            <div id="settings-tab-crawler" style="display: none;">
              <h3 class="noselect" style="margin-top: 0; margin-bottom: 25px; font-size: 16px; display: flex; align-items: center; gap: 8px;">
                <i class="ph ph-sliders" style="font-size: 18px; transform: translateY(-1px);"></i>
                پیکربندی رفتار کرالرها
              </h3>
              <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 30px;">
                در این بخش می‌توانید سرعت، تاخیر و سایر تنظیمات حیاتی ربات‌های کرالر را شخصی‌سازی کنید.
              </p>
              
              <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
                <!-- Divar Config Card -->
                <div class="card" style="padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                  <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                    <img src="assets/images/divar_logo.ico" width="30" height="30" style="border-radius: 8px;">
                    <div>
                      <h4 style="margin: 0; font-size: 15px;">تنظیمات دیوار</h4>
                      <div class="status-text">دیوار</div>
                    </div>
                  </div>
                  
                  <div style="margin-bottom: 15px;">
                    <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">تأخیر بین درخواست‌ها (ثانیه)</label>
                    <input type="number" step="0.1" id="config-divar-delay" class="custom-input" lang="en" style="font-family: Arial, sans-serif !important; width: 100%; direction: ltr; text-align: left;" placeholder="مثال: 1.5">
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">* عدد کمتر = سرعت بیشتر (خطر بن شدن)</div>
                  </div>
                  

                  
                  <button class="glow-btn" style="width: 100%;" onclick="saveCrawlerConfig('divar', this)">ذخیره تنظیمات</button>
                </div>
              </div>
            </div>
            
                        <!-- Platforms Tab -->
            <div id="settings-tab-platforms" style="display: none;">
              <h3 class="noselect" style="margin-top: 0; margin-bottom: 25px; font-size: 16px; display: flex; align-items: center; gap: 8px;">
                <i class="ph ph-paper-plane-right"></i>
                پیکربندی پلتفرم‌های ارسال پیام
              </h3>
              <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 30px;">
                در این بخش می‌توانید سرعت، تاخیر و سایر تنظیمات ربات‌های ارسال پیام را شخصی‌سازی کنید.
              </p>
              
              <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
                <!-- Rubika Config Card -->
                <div class="card" style="padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                  <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                    <img src="assets/images/rubika_logo.png" width="32" height="32" style="border-radius: 8px; filter: drop-shadow(0 0 5px rgba(29, 177, 101, 0.4));">
                    <div>
                      <h4 style="margin: 0; font-size: 15px;">تنظیمات پیام‌رسان روبیکا</h4>
                      <div class="status-text">روبیکا</div>
                    </div>
                  </div>
                  
                  <div style="margin-bottom: 15px;">
                    <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">تأخیر بین ارسال پیام‌ها (ثانیه)</label>
                    <input type="number" step="0.1" id="config-rubika-delay" class="custom-input" lang="en" style="font-family: Arial, sans-serif !important; width: 100%; direction: ltr; text-align: left;" placeholder="مثال: 5.0">
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">* عدد کمتر = سرعت بیشتر (خطر مسدودی حساب)</div>
                  </div>
                  
                  <button class="glow-btn" style="width: 100%;" onclick="saveCrawlerConfig('rubika', this)">ذخیره تنظیمات</button>
                </div>

<!-- Bale Config Card -->
                <div class="card" style="padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                  <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                    <img src="assets/images/bale_logo.png" width="32" height="32" style="border-radius: 8px; filter: drop-shadow(0 0 5px rgba(29, 177, 101, 0.4));">
                    <div>
                      <h4 style="margin: 0; font-size: 15px;">تنظیمات پیام‌رسان بله</h4>
                      <div class="status-text">بله</div>
                    </div>
                  </div>
                  
                  <div style="margin-bottom: 15px;">
                    <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">تأخیر بین ارسال پیام‌ها (ثانیه)</label>
                    <input type="number" step="0.1" id="config-bale-delay" class="custom-input" lang="en" style="font-family: Arial, sans-serif !important; width: 100%; direction: ltr; text-align: left;" placeholder="مثال: 5.0">
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">* عدد کمتر = سرعت بیشتر (خطر مسدودی حساب)</div>
                  </div>
                  
                  <button class="glow-btn" style="width: 100%;" onclick="saveCrawlerConfig('bale', this)">ذخیره تنظیمات</button>
                </div>

<div class="card" style="padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                  <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                    <img src="assets/images/divar_logo.ico" width="30" height="30" style="border-radius: 8px;">
                    <div>
                      <h4 style="margin: 0; font-size: 15px;">تنظیمات دیوار</h4>
                      <div class="status-text">دیوار</div>
                    </div>
                  </div>
                  
                  <div style="margin-bottom: 15px;">
                    <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">تأخیر بین درخواست‌ها (ثانیه)</label>
                    <input type="number" step="0.1" id="config-divar-delay" class="custom-input" lang="en" style="font-family: Arial, sans-serif !important; width: 100%; direction: ltr; text-align: left;" placeholder="مثال: 1.5">
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">* عدد کمتر = سرعت بیشتر (خطر بن شدن)</div>
                  </div>
                  

                  
                  <button class="glow-btn" style="width: 100%;" onclick="saveCrawlerConfig('divar', this)">ذخیره تنظیمات</button>
                </div>
              </div>
            </div>
            
                        <!-- Platforms Tab -->
            <div id="settings-tab-platforms" style="display: none;">
              <h3 class="noselect" style="margin-top: 0; margin-bottom: 25px; font-size: 16px; display: flex; align-items: center; gap: 8px;">
                <i class="ph ph-paper-plane-right"></i>
                پیکربندی پلتفرم‌های ارسال پیام
              </h3>
              <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 30px;">
                در این بخش می‌توانید سرعت، تاخیر و سایر تنظیمات ربات‌های ارسال پیام را شخصی‌سازی کنید.
              </p>
              
              <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
                <!-- Bale Config Card -->
                <div class="card" style="padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                  <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                    <img src="assets/images/bale_logo.png" width="32" height="32" style="border-radius: 8px; filter: drop-shadow(0 0 5px rgba(29, 177, 101, 0.4));">
                    <div>
                      <h4 style="margin: 0; font-size: 15px;">تنظیمات پیام‌رسان بله</h4>
                      <div class="status-text">بله</div>
                    </div>
                  </div>
                  
                  <div style="margin-bottom: 15px;">
                    <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">تأخیر بین ارسال پیام‌ها (ثانیه)</label>
                    <input type="number" step="0.1" id="config-bale-delay" class="custom-input" lang="en" style="font-family: Arial, sans-serif !important; width: 100%; direction: ltr; text-align: left;" placeholder="مثال: 5.0">
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">* عدد کمتر = سرعت بیشتر (خطر مسدودی حساب)</div>
                  </div>
                  
                  <button class="glow-btn" style="width: 100%;" onclick="saveCrawlerConfig('bale', this)">ذخیره تنظیمات</button>
                </div>
              </div>
            </div>
            
            <!-- Sessions Tab -->
            <div id="settings-tab-sessions">
              <h3 class="noselect" style="margin-top: 0; margin-bottom: 25px; font-size: 16px; display: flex; align-items: center; gap: 8px;">
                <i class="ph ph-key" style="font-size: 18px; transform: translateY(-1px);"></i>
                مدیریت نشست‌های فعال (Authentication)
              </h3>
            
            <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 30px;">
              برای اتصال سیستم به پلتفرم‌های مختلف (مثل دیوار، شیپور و...) وضعیت نشست آن‌ها را بررسی کرده و در صورت نیاز توکن جدید ثبت کنید.
            </p>
            
            <!-- Services Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
              
              <!-- Divar Card -->
              <div style="background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(0, 240, 255, 0.15); border-radius: 15px; padding: 25px; transition: 0.3s;" id="card-divar">
                
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 45px; height: 45px; background: rgba(0,0,0,0.3); border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.05);">
                      <img src="assets/images/divar_logo.ico" width="28" height="28" style="border-radius: 6px;">
                    </div>
                    <div>
                      <h4 class="noselect" style="margin: 0 0 5px 0; font-size: 15px; color: white;">دیوار (Divar)</h4>
                      <div id="badge-divar" style="font-size: 11px; color: var(--text-muted);">نیاز به بررسی</div>
                    </div>
                  </div>
                </div>
                
                <!-- Action Area -->
                <div id="divar-session-action">
                   <button class="glow-btn" style="width: 100%;" onclick="checkDivarSessionUI()">بررسی وضعیت نشست دیوار</button>
                </div>
                
                <!-- Input Form (Hidden by default) -->
                <div id="divar-session-form" style="display: none; margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px;">
                   
                   <!-- Auto Login (SMS) -->
                   <div id="divar-auto-login">
                     <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">جهت اتصال خودکار به دیوار، شماره موبایل خود را وارد کنید تا کد تایید ارسال شود:</p>
                     
                     <div id="divar-phone-step">
                       <input type="text" id="input-divar-phone" class="custom-input" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr;" placeholder="مثلاً 09123456789" autocomplete="off">
                       <button class="glow-btn" style="width: 100%;" onclick="requestDivarCode()">ارسال کد تایید پیامکی</button>
                     </div>
                     
                     <div id="divar-code-step" style="display: none;">
                       <input type="text" id="input-divar-code" class="custom-input" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr; text-align: center; letter-spacing: 5px; font-weight: bold;" placeholder="کد 6 رقمی پیامک شده" autocomplete="off">
                       <button class="glow-btn" style="width: 100%;" onclick="verifyDivarCode()">تایید و اتصال به دیوار</button>
                       <button style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: transparent; color: var(--text-muted); border: none; cursor: pointer; margin-top: 5px;" onclick="resetDivarAuth()">تغییر شماره / تلاش مجدد</button>
                     </div>
                   </div>
                   
                   <div style="text-align: center; margin: 15px 0;">
                     <span style="font-size: 11px; color: rgba(255,255,255,0.2);">──────── یا ────────</span>
                   </div>
                   
                   <!-- Manual Login -->
                   <div id="divar-manual-login">
                     <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">در صورت بروز مشکل در پیامک، توکن (Token) خود را مستقیماً وارد کنید:</p>
                     <input type="text" id="input-divar-token" class="custom-input" style="width: 100%; font-size: 12px; padding: 10px; margin-bottom: 10px; direction: ltr; font-family: monospace;" placeholder="eyJhGciOiJIUzI1Ni..." autocomplete="off">
                     <button style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: rgba(255,255,255,0.05); color: white; border: 1px solid rgba(255,255,255,0.1); cursor: pointer;" onclick="saveDivarTokenUI()">ثبت توکن دستی</button>
                   </div>
                   
                </div>
                
              </div>
              
              <!-- Rubika Card -->
              <div style="background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(0, 240, 255, 0.15); border-radius: 15px; padding: 25px; transition: 0.3s;" id="card-rubika">
                
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 45px; height: 45px; background: rgba(0,0,0,0.3); border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.05);">
                      <img src="assets/images/rubika_logo.png" width="32" height="32" style="border-radius: 8px; filter: drop-shadow(0 0 5px rgba(29, 177, 101, 0.4));">
                    </div>
                    <div>
                      <h4 class="noselect" style="margin: 0 0 5px 0; font-size: 15px; color: white;">روبیکا</h4>
                      <div id="badge-rubika" style="font-size: 11px; color: var(--text-muted);">نیاز به بررسی</div>
                    </div>
                  </div>
                </div>
                
                <!-- Action Area -->
                <div id="rubika-session-action">
                   <button class="glow-btn" style="width: 100%;" onclick="checkRubikaSessionUI()">بررسی وضعیت نشست روبیکا</button>
                </div>
                
                <!-- Input Form (Hidden by default) -->
                <div id="rubika-session-form" style="display: none; margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px;">
                   
                   <!-- Auto Login (SMS) -->
                   <div id="rubika-auto-login">
                     <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">جهت اتصال خودکار به روبیکا، شماره موبایل خود را وارد کنید تا کد تایید ارسال شود:</p>
                     
                     <div id="rubika-phone-step">
                       <input type="text" id="input-rubika-phone" class="custom-input" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr;" placeholder="مثلاً 09123456789" autocomplete="off">
                       <button class="glow-btn" style="width: 100%;" onclick="requestRubikaCode()">ارسال کد تایید پیامکی</button>
                     </div>
                     
                     <div id="rubika-code-step" style="display: none;">
                       <input type="text" id="input-rubika-code" class="custom-input" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr; text-align: center; letter-spacing: 5px; font-weight: bold;" placeholder="کد 6 رقمی پیامک شده" autocomplete="off">
                       <button class="glow-btn" style="width: 100%;" onclick="verifyRubikaCode()">تایید و اتصال به روبیکا</button>
                       <button style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: transparent; color: var(--text-muted); border: none; cursor: pointer; margin-top: 5px;" onclick="resetRubikaAuth()">تغییر شماره / تلاش مجدد</button>
                     </div>
                   </div>
                   
                   <div style="text-align: center; margin: 15px 0;">
                     <span style="font-size: 11px; color: rgba(255,255,255,0.2);">──────── یا ────────</span>
                   </div>
                   
                   <!-- Manual Login -->
                   <div id="rubika-manual-login">
                     <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">در صورت بروز مشکل در پیامک، توکن (Token) خود را مستقیماً وارد کنید:</p>
                     <input type="text" id="input-rubika-token" class="custom-input" style="width: 100%; font-size: 12px; padding: 10px; margin-bottom: 10px; direction: ltr; font-family: monospace;" placeholder="eyJhGciOiJIUzI1Ni..." autocomplete="off">
                     <button style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: rgba(255,255,255,0.05); color: white; border: 1px solid rgba(255,255,255,0.1); cursor: pointer;" onclick="saveRubikaTokenUI()">ثبت توکن دستی</button>
                   </div>
                   
                
                </div>
              </div>

<!-- Bale Card -->
              <div style="background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(0, 240, 255, 0.15); border-radius: 15px; padding: 25px; transition: 0.3s;" id="card-bale">
                
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 45px; height: 45px; background: rgba(0,0,0,0.3); border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.05);">
                      <img src="assets/images/bale_logo.png" width="32" height="32" style="border-radius: 8px; filter: drop-shadow(0 0 5px rgba(29, 177, 101, 0.4));">
                    </div>
                    <div>
                      <h4 class="noselect" style="margin: 0 0 5px 0; font-size: 15px; color: white;">بله</h4>
                      <div id="badge-bale" style="font-size: 11px; color: var(--text-muted);">نیاز به بررسی</div>
                    </div>
                  </div>
                </div>
                
                <!-- Action Area -->
                <div id="bale-session-action">
                   <button class="glow-btn" style="width: 100%;" onclick="checkBaleSessionUI()">بررسی وضعیت نشست بله</button>
                </div>
                
                <!-- Input Form (Hidden by default) -->
                <div id="bale-session-form" style="display: none; margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px;">
                   
                   <!-- Auto Login (SMS) -->
                   <div id="bale-auto-login">
                     <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">جهت اتصال خودکار به بله، شماره موبایل خود را وارد کنید تا کد تایید ارسال شود:</p>
                     
                     <div id="bale-phone-step">
                       <input type="text" id="input-bale-phone" class="custom-input" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr;" placeholder="مثلاً 09123456789" autocomplete="off">
                       <button class="glow-btn" style="width: 100%;" onclick="requestBaleCode()">ارسال کد تایید پیامکی</button>
                     </div>
                     
                     <div id="bale-code-step" style="display: none;">
                       <input type="text" id="input-bale-code" class="custom-input" style="width: 100%; padding: 12px; margin-bottom: 10px; direction: ltr; text-align: center; letter-spacing: 5px; font-weight: bold;" placeholder="کد 6 رقمی پیامک شده" autocomplete="off">
                       <button class="glow-btn" style="width: 100%;" onclick="verifyBaleCode()">تایید و اتصال به بله</button>
                       <button style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: transparent; color: var(--text-muted); border: none; cursor: pointer; margin-top: 5px;" onclick="resetBaleAuth()">تغییر شماره / تلاش مجدد</button>
                     </div>
                   </div>
                   
                   <div style="text-align: center; margin: 15px 0;">
                     <span style="font-size: 11px; color: rgba(255,255,255,0.2);">──────── یا ────────</span>
                   </div>
                   
                   <!-- Manual Login -->
                   <div id="bale-manual-login">
                     <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.6;">در صورت بروز مشکل در پیامک، توکن (Token) خود را مستقیماً وارد کنید:</p>
                     <input type="text" id="input-bale-token" class="custom-input" style="width: 100%; font-size: 12px; padding: 10px; margin-bottom: 10px; direction: ltr; font-family: monospace;" placeholder="eyJhGciOiJIUzI1Ni..." autocomplete="off">
                     <button style="width: 100%; padding: 10px; font-size: 12px; border-radius: 8px; background: rgba(255,255,255,0.05); color: white; border: 1px solid rgba(255,255,255,0.1); cursor: pointer;" onclick="saveBaleTokenUI()">ثبت توکن دستی</button>
                   </div>
                   
                
                </div>
              </div>
              <!-- Placeholder for future sites -->
              <div style="background: rgba(18, 23, 33, 0.3); border: 1px dashed rgba(255, 255, 255, 0.1); border-radius: 15px; padding: 25px; display: flex; align-items: center; justify-content: center; opacity: 0.5;">
                <div style="text-align: center;">
                  <i class="ph ph-plus" style="font-size: 24px; color: var(--text-muted); margin-bottom: 5px;"></i>
                  <div style="font-size: 13px; color: var(--text-muted);">پلتفرم‌های جدید (به زودی)</div>
                </div>
              </div>

            </div>
            
          </div>
          
        </div>
      </div>
  </main>

  <script src="assets/script.js?v=1791106072"></script>

    <!-- Custom Alert Modal -->
  <div id="custom-alert-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(5, 5, 16, 0.85); backdrop-filter: blur(10px); z-index: 9999; align-items: center; justify-content: center;">
    
    <div style="background: linear-gradient(145deg, rgba(20, 25, 40, 0.9), rgba(10, 15, 25, 0.9)); border: 1px solid rgba(0, 240, 255, 0.2); border-radius: 20px; width: 90%; max-width: 380px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5), 0 0 30px rgba(0, 240, 255, 0.1), inset 0 0 20px rgba(0, 240, 255, 0.02); overflow: hidden; animation: alertPop 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
      
      <!-- Header (Top Left LTR) -->
      <div style="direction: ltr; background: rgba(0, 0, 0, 0.3); padding: 12px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); display: flex; align-items: center; gap: 10px;">
        <i class="ph ph-shield-check" style="color: var(--accent); font-size: 18px;"></i>
        <h3 class="noselect" style="margin: 0; color: #fff; font-size: 13px; font-family: 'Courier New', Courier, monospace; letter-spacing: 1px; font-weight: bold;">SIMORIX ADHUNTER</h3>
      </div>
      
      <!-- Body -->
      <div style="padding: 40px 25px; color: #e2e8f0; font-size: 15px; line-height: 1.8; text-align: center; direction: rtl;" id="custom-alert-msg">
      </div>
      
      <!-- Footer (Full width button) -->
      <div style="padding: 0 20px 20px 20px;">
        <button class="glow-btn" style="width: 100%; padding: 14px; border-radius: 12px; font-size: 15px; font-weight: bold; display: flex; justify-content: center; align-items: center; gap: 8px;" onclick="closeCustomAlert()">
          متوجه شدم
        </button>
      </div>
      
    </div>
  </div>
  </div>


  <!-- Password Change Modal -->
  <div id="password-modal" class="modal-overlay">
    <div class="modal-box">
      <h3 style="margin-top: 0; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-key" style="color: var(--accent); font-size: 24px;"></i> تغییر رمز عبور
      </h3>
      
      <div style="margin-bottom: 15px;">
        <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">رمز عبور فعلی</label>
        <input type="password" id="input-curr-pwd" class="custom-input" style="width: 100%; direction: ltr;">
      </div>
      
      <div style="margin-bottom: 25px;">
        <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">رمز عبور جدید</label>
        <input type="password" id="input-new-pwd" class="custom-input" style="width: 100%; direction: ltr;">
      </div>
      
      <div style="display: flex; gap: 15px; margin-top: 10px;">
        <button class="glow-btn" style="flex: 1;" onclick="submitPasswordChange(this)">ذخیره تغییرات</button>
        <button class="glow-btn outline" style="flex: 1;" onclick="closePasswordModal()">انصراف</button>
      </div>
    </div>
  </div>


  <!-- Custom Confirm Modal -->
  <div id="custom-confirm-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(5, 5, 16, 0.85); backdrop-filter: blur(10px); z-index: 10000; align-items: center; justify-content: center;">
    
    <div style="background: linear-gradient(145deg, rgba(30, 20, 20, 0.9), rgba(15, 10, 15, 0.9)); border: 1px solid rgba(255, 77, 79, 0.2); border-radius: 20px; width: 90%; max-width: 380px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5), 0 0 30px rgba(255, 77, 79, 0.1); overflow: hidden; animation: alertPop 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
      
      <div style="direction: ltr; background: rgba(0, 0, 0, 0.3); padding: 12px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); display: flex; align-items: center; gap: 10px;">
        <i class="ph ph-warning" style="color: #ff4d4f; font-size: 18px;"></i>
        <h3 class="noselect" style="margin: 0; color: #fff; font-size: 13px; font-family: 'Courier New', Courier, monospace; letter-spacing: 1px; font-weight: bold;">SYSTEM WARNING</h3>
      </div>
      
      <div style="padding: 25px 20px; text-align: center;">
        <div style="width: 60px; height: 60px; border-radius: 50%; background: rgba(255, 77, 79, 0.1); display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
          <i class="ph ph-trash" style="color: #ff4d4f; font-size: 30px;"></i>
        </div>
        
        <p id="custom-confirm-msg" style="color: rgba(255, 255, 255, 0.9); font-size: 15px; font-weight: 500; line-height: 1.6; margin: 0 0 25px 0;">پیام تایید</p>
        
        <div style="display: flex; gap: 10px;">
          <button class="glow-btn outline" style="flex: 1; border-color: rgba(255,255,255,0.2); color: white;" onclick="closeCustomConfirm(false)">انصراف</button>
          <button class="glow-btn" style="flex: 1; background: rgba(255, 77, 79, 0.1); border-color: rgba(255, 77, 79, 0.4); color: #ff4d4f; box-shadow: none;" onclick="closeCustomConfirm(true)">حذف کن</button>
        </div>
      </div>
      
    </div>
  </div>

  <!-- Toast Container -->
  <div id="toast-container" style="position: fixed; top: 15px; right: 120px; z-index: 9999; display: flex; flex-direction: column; gap: 10px; pointer-events: none;"></div>

</body>
</html>

