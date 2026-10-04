}

let baleTransactionHash = '';

async function checkBaleSessionUI() {
  const btn = document.querySelector('#bale-session-action button');
  const badge = document.getElementById('badge-bale');
  const form = document.getElementById('bale-session-form');
  const actionDiv = document.getElementById('bale-session-action');
  
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; margin-left: 5px;"></i> در حال بررسی...';
  
  try {
    const res = await fetch('api/settings.php?action=get_bale_token');
    const data = await res.json();
    
    if (data.status === 'success') {
      badge.innerHTML = '<span style="color: #4ade80; font-weight: bold; display: inline-flex; align-items: center; gap: 5px;"><i class="ph ph-check-circle"></i> متصل و فعال <i class="ph ph-x" style="color: #ff4d4f; cursor: pointer; margin-right: 10px; font-size: 14px; background: rgba(255,77,79,0.1); border-radius: 50%; padding: 2px;" onclick="deleteBaleSession()" title="حذف نشست"></i></span>';
      btn.innerHTML = 'بررسی مجدد وضعیت';
      
      form.style.display = 'none';
      
      // Update card border to green
      document.getElementById('card-bale').style.borderColor = 'rgba(74, 222, 128, 0.4)';
      document.getElementById('card-bale').style.boxShadow = '0 0 20px rgba(74, 222, 128, 0.1)';
      
    } else {
      badge.innerHTML = '<span style="color: #ff4d4f; font-weight: bold;"><i class="ph ph-warning-circle"></i> یافت نشد / منقضی</span>';
      
      // Hide action button, show form
      actionDiv.style.display = 'none';
      form.style.display = 'block';
      
      // Update card border to red
      document.getElementById('card-bale').style.borderColor = 'rgba(255, 77, 79, 0.4)';
    }
  } catch(e) {
    alert("خطا در ارتباط با سرور");
    btn.innerHTML = 'بررسی وضعیت نشست بله';
  }
}

async function saveBaleTokenUI() {
  const token = document.getElementById('input-bale-token').value;
  if (!token || token.length < 20) {
    alert("لطفاً یک توکن معتبر وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#bale-session-form button');
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; margin-left: 5px;"></i> در حال ذخیره...';
  
  try {
    const res = await fetch('api/settings.php?action=save_bale_token', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token: token })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      alert("توکن با موفقیت در هسته سرور ذخیره شد!");
      
      // Reset UI to success state
      document.getElementById('bale-session-form').style.display = 'none';
      document.getElementById('bale-session-action').style.display = 'block';
      checkBaleSessionUI(); // Recheck to show success badge
      
    } else {
      alert("خطا در ذخیره توکن: " + data.message);
      btn.innerHTML = 'ثبت و فعال‌سازی نشست';
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    btn.innerHTML = 'ثبت و فعال‌سازی نشست';
  }
}

async function requestBaleCode() {
  const phone = document.getElementById('input-bale-phone').value;
  if (!phone || phone.length < 10) {
    alert("لطفاً یک شماره موبایل معتبر وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#bale-phone-step button');
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال ارسال...';
  
  try {
    const res = await fetch('api/settings.php?action=request_bale_code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ phone: phone })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      baleTransactionHash = data.transaction_hash;
      document.getElementById('bale-phone-step').style.display = 'none';
      document.getElementById('bale-code-step').style.display = 'block';
    } else {
      alert(data.message);
      btn.innerHTML = originalText;
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    btn.innerHTML = originalText;
  }
}

async function verifyBaleCode() {
  const phone = document.getElementById('input-bale-phone').value;
  const code = document.getElementById('input-bale-code').value;
  
  if (!code || code.length < 4) {
    alert("لطفاً کد تایید را وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#bale-code-step button.glow-btn');
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال تایید...';
  
  try {
    const res = await fetch('api/settings.php?action=verify_bale_code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ phone: phone, code: code, transaction_hash: baleTransactionHash })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      alert("احراز هویت با موفقیت انجام شد و نشست متصل گردید!");
      document.getElementById('bale-session-form').style.display = 'none';
      document.getElementById('bale-session-action').style.display = 'block';
      checkBaleSessionUI();
    } else {
      alert(data.message);
      btn.innerHTML = originalText;
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    btn.innerHTML = originalText;
  }
}

function resetBaleAuth() {
  document.getElementById('bale-code-step').style.display = 'none';
  document.getElementById('bale-phone-step').style.display = 'block';
  document.getElementById('input-bale-code').value = '';
  document.querySelector('#bale-phone-step button').innerHTML = 'ارسال کد تایید پیامکی';
}

async function deleteBaleSession() {
  const isConfirmed = await customConfirm("آیا مطمئن هستید که می‌خواهید این نشست را حذف کنید؟");
  if (!isConfirmed) return;
  
  const badge = document.getElementById('badge-bale');
  badge.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال حذف...';
  
  try {
    const res = await fetch('api/settings.php?action=delete_bale_token');
    await res.json();
    checkBaleSessionUI();
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد");
  }
}



// Profile Menu Logic
function toggleProfileMenu() {
  const menu = document.getElementById('profile-menu');
  menu.classList.toggle('show');
}

// Close menu when clicking outside
document.addEventListener('click', function(event) {
  const container = document.getElementById('profile-dropdown-container');
  const menu = document.getElementById('profile-menu');
  if (container && !container.contains(event.target)) {
    menu.classList.remove('show');
  }
});

// --- Password Change Logic ---
function openPasswordModal() {
  document.getElementById('profile-menu').classList.remove('show'); // close dropdown
  document.getElementById('input-curr-pwd').value = '';
  document.getElementById('input-new-pwd').value = '';
  document.getElementById('password-modal').classList.add('show');
}

function closePasswordModal() {
  document.getElementById('password-modal').classList.remove('show');
}

async function submitPasswordChange(btn) {
  const curr = document.getElementById('input-curr-pwd').value;
  const newp = document.getElementById('input-new-pwd').value;
  
  if (!curr || !newp) {
    alert("لطفاً تمام فیلدها را پر کنید.");
    return;
  }
  
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال ثبت...';
  
  try {
    const res = await fetch('api/change_password.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ current_password: curr, new_password: newp })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      alert("رمز عبور با موفقیت تغییر کرد! لطفاً مجدداً وارد شوید.");
      window.location.href = '/logout.php';
    } else {
      alert(data.message);
      btn.innerHTML = originalText;
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    btn.innerHTML = originalText;
  }
}

// --- Settings Tabs ---
function switchSettingsTab(tabName) {
  localStorage.setItem('activeSettingsTab', tabName);
  // Update inner nav
  document.getElementById('view-settings').querySelectorAll('.inner-nav-item').forEach(el => el.classList.remove('active'));
  document.getElementById('nav-settings-' + tabName).classList.add('active');
  
  // Hide all tabs
  document.getElementById('settings-tab-sessions').style.display = 'none';
  document.getElementById('settings-tab-crawler').style.display = 'none';
  if(document.getElementById('settings-tab-platforms')) document.getElementById('settings-tab-platforms').style.display = 'none';
  
  // Show target tab
  document.getElementById('settings-tab-' + tabName).style.display = 'block';
  
  if (tabName === 'crawler') {
    loadCrawlerConfig('bale');
  }
}

async function loadCrawlerConfig(platform) {
  try {
    const res = await fetch(`api/crawler_config.php?action=get&platform=${platform}`);
    const data = await res.json();
    if (platform === 'bale') {
      document.getElementById('config-bale-delay').value = data.REQUEST_DELAY_SECONDS || 1.5;
    }
  } catch(e) {
    console.error(e);
  }
}


// --- Completed Crawls ---
async function loadCompletedCrawls() {
  const container = document.getElementById('completed-crawls-container');
  if(!container) return;
  
  container.innerHTML = '<p style="color: var(--text-muted); font-size: 14px;">در حال بارگذاری...</p>';
  
  try {
    const res = await fetch('api/crawls.php?action=list');
    const data = await res.json();
    
    if (data.status === 'success') {
      if (data.data.length === 0) {
        container.innerHTML = '<p style="color: var(--text-muted); font-size: 14px;">در حال حاضر هیچ کرالی ثبت نشده است.</p>';
        return;
      }
      
            const senderSelect = document.getElementById('sender-crawl-list');
      if (senderSelect) {
        senderSelect.innerHTML = '<option value="" disabled selected hidden>انتخاب کنید...</option>';
        data.data.forEach(item => {
          senderSelect.innerHTML += `<option value="${item.id}">${item.topic} (${item.item_count} رکورد - ${item.platform})</option>`;
        });
      }
      container.innerHTML = '';
      data.data.forEach(item => {
        const card = document.createElement('div');
        card.style.cssText = 'background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center;';
        
        card.innerHTML = `
          <div>
            <div style="font-weight: bold; color: white; margin-bottom: 5px; font-size: 15px;">موضوع: ${item.topic} <span style="font-size:12px; color:var(--text-muted); margin-right:10px;">(${item.platform})</span></div>
            <div style="font-size: 12px; color: var(--text-muted); display: flex; gap: 15px;">
              <span><i class="ph ph-clock"></i> ${item.created_at}</span>
              <span><i class="ph ph-database"></i> ${item.item_count} رکورد</span>
            </div>
          </div>
          <div style="display: flex; gap: 10px;">
            <a href="api/crawls.php?action=download&format=json&id=${item.id}" target="_blank" class="glow-btn outline" style="padding: 6px 12px; font-size: 12px; text-decoration: none; display: flex; align-items: center; gap: 5px;">
              <i class="ph ph-file-code"></i> JSON
            </a>
            <a href="api/crawls.php?action=download&format=csv&id=${item.id}" target="_blank" class="glow-btn outline" style="padding: 6px 12px; font-size: 12px; text-decoration: none; display: flex; align-items: center; gap: 5px; color: #4ade80; border-color: rgba(74, 222, 128, 0.3);">
              <i class="ph ph-file-csv"></i> CSV
            </a>
            <button class="glow-btn outline" style="padding: 6px 12px; font-size: 14px; color: #ff4d4f; border-color: rgba(255, 77, 79, 0.3); display: flex; align-items: center; justify-content: center; line-height: 0;" onclick="deleteCrawl(${item.id})">
              <i class="ph ph-trash"></i>
            </button>
          </div>
        `;
        container.appendChild(card);
      });
    }
  } catch (e) {
    container.innerHTML = '<p style="color: #ff4d4f; font-size: 14px;">خطا در دریافت اطلاعات از سرور.</p>';
  }
}

async function deleteCrawl(id) {
  const isConfirmed = await customConfirm("آیا از حذف این کرال و تمام اطلاعات آن اطمینان دارید؟ این عمل غیرقابل بازگشت است.");
  if (!isConfirmed) return;
  
  try {
    const res = await fetch('api/crawls.php?action=delete', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({id: id})
    });
    const data = await res.json();
    if (data.status === 'success') {
      loadCompletedCrawls();
    } else {
      alert("خطا در حذف");
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد");
  }
}

// Ensure load is called when switching to 'all-crawls' tab
if (!window.originalSwitchCrawlerTab) { window.originalSwitchCrawlerTab = switchCrawlerTab; }
var originalSwitchCrawlerTab = window.originalSwitchCrawlerTab;
switchCrawlerTab = function(tabName, element) {
    localStorage.setItem('activeCrawlerTab', tabName);
    originalSwitchCrawlerTab(tabName, element);
    if (tabName === 'all-crawls') {
        loadCompletedCrawls();
    }
};


// --- Auto Restore Views ---
document.addEventListener('DOMContentLoaded', () => {
    // Remove FOUC fix style
    const foucFix = document.getElementById('fouc-fix');
    if(foucFix) foucFix.remove();
    
    const activeView = localStorage.getItem('activeView');
    if (activeView) {
        let el = document.querySelector(`[onclick="switchView('${activeView}', this)"]`);
        switchView(activeView, el);
    }
    updateTasksSpinner();
    
    const activeCrawlerTab = localStorage.getItem('activeCrawlerTab');
    if (activeCrawlerTab) {
        // find the element
        let el = document.getElementById('nav-' + activeCrawlerTab) || document.querySelector(`[onclick="switchCrawlerTab('${activeCrawlerTab}', this)"]`);
        if (el) switchCrawlerTab(activeCrawlerTab, el);
    }
    
    const activeSettingsTab = localStorage.getItem('activeSettingsTab');
    if (activeSettingsTab) {
        switchSettingsTab(activeSettingsTab);
    }
    
    // Load Dashboard
    loadDashboardData();
    checkDashboardSession();

});

// --- Custom Number Input ---
function adjustPages(delta) {
    const input = document.getElementById('bale-pages');
    if (!input) return;
    let val = parseInt(input.value) || 1;
    val += delta;
    if (val < 1) val = 1;
    input.value = val;
}


// --- Tasks Spinner Sync ---
function updateTasksSpinner() {
    const spinner = document.getElementById('running-tasks-spinner');
    if (!spinner) return;
    
    let hasRunning = false;
    for (const key in activeTasks) {
        if (activeTasks[key].status === 'running') {
            hasRunning = true;
            break;
        }
    }
    
    if (hasRunning) {
        spinner.style.animation = 'spin 2s linear infinite';
    } else {
        spinner.style.animation = 'none';
    }
}


async function deleteBaleSession() {
  const isConfirmed = await customConfirm("آیا مطمئن هستید که می‌خواهید این نشست را حذف کنید؟");
  if (!isConfirmed) return;
  
  const badge = document.getElementById('badge-bale');
  badge.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال حذف...';
  
  try {
    const res = await fetch('api/settings.php?action=delete_bale_token');
    await res.json();
    checkBaleSessionUI();
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد");
  }
}



// --- Global Search ---
const globalSearchIndex = [
  { title: "ابزار کاوش هوشمند (کرالر)", icon: "ph-robot", keywords: ["کرال", "کاوش", "جستجو", "ربات", "اسکریپت", "crawler", "شروع"], action: () => { switchView('view-crawlers', document.querySelector('[onclick="switchView(\'view-crawlers\', this)"]')); switchCrawlerTab('running-crawls', document.getElementById('nav-running-crawls')); } },
  { title: "تاریخچه کرال‌ها (انجام شده)", icon: "ph-database", keywords: ["انجام شده", "تاریخچه", "دانلود", "csv", "json", "خروجی", "لیست"], action: () => { switchView('view-crawlers', document.querySelector('[onclick="switchView(\'view-crawlers\', this)"]')); switchCrawlerTab('all-crawls', document.getElementById('nav-all-crawls')); } },
  { title: "پیکربندی کرالرها", icon: "ph-gear", keywords: ["تنظیمات", "پیکربندی", "تاخیر", "settings", "config"], action: () => { switchView('view-settings', document.querySelector('[onclick="switchView(\'view-settings\', this)"]')); switchSettingsTab('crawler-config'); } },
  { title: "نشست‌ها (احراز هویت / توکن)", icon: "ph-key", keywords: ["نشست", "اکانت", "توکن", "احراز هویت", "دیوار", "لاگین", "session", "auth", "ورود"], action: () => { switchView('view-settings', document.querySelector('[onclick="switchView(\'view-settings\', this)"]')); switchSettingsTab('sessions'); } },
  { title: "تغییر رمز عبور", icon: "ph-lock-key", keywords: ["رمز", "عبور", "پسورد", "امنیت", "password"], action: () => openPasswordModal() },
  { title: "داشبورد اصلی", icon: "ph-squares-four", keywords: ["خانه", "داشبورد", "اصلی", "home", "dashboard"], action: () => switchView('view-dashboard', document.querySelector('[onclick="switchView(\'view-dashboard\', this)"]')) }
];

function handleGlobalSearch() {
  const term = document.getElementById('global-search').value.toLowerCase().trim();
  const suggestionsBox = document.getElementById('search-suggestions');
  
  if (term.length === 0) {
    suggestionsBox.classList.remove('show');
    return;
  }
  
  let resultsHtml = '';
  let hasResults = false;
  
  // 1. Search in global index
  globalSearchIndex.forEach((item, index) => {
    const matchTitle = item.title.toLowerCase().includes(term);
    const matchKeyword = item.keywords.some(k => k.toLowerCase().includes(term));
    if (matchTitle || matchKeyword) {
      hasResults = true;
      resultsHtml += `
        <div class="search-suggestion-item" onclick="executeSearchAction(${index})" style="padding: 12px 15px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; gap: 10px; color: white; transition: 0.2s;">
          <div style="background: rgba(255,255,255,0.05); border-radius: 8px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; color: var(--accent);">
            <i class="ph ${item.icon}" style="font-size: 18px;"></i>
          </div>
          <div>
            <div style="font-size: 13px; font-weight: bold;">${item.title}</div>
            <div style="font-size: 11px; color: var(--text-muted); margin-top: 3px;">بخش پنل مدیریت</div>
          </div>
        </div>
      `;
    }
  });
  
  if (hasResults) {
    suggestionsBox.innerHTML = resultsHtml;
    suggestionsBox.classList.add('show');
  } else {
    suggestionsBox.innerHTML = `<div style="padding: 20px; text-align: center; color: var(--text-muted); font-size: 13px;">نتیجه‌ای یافت نشد</div>`;
    suggestionsBox.classList.add('show');
  }
}

function executeSearchAction(index) {
  const item = globalSearchIndex[index];
  if(item && item.action) {
    item.action();
  }
  document.getElementById('global-search').value = '';
  document.getElementById('search-suggestions').classList.remove('show');
}

// Close search suggestions when clicking outside
document.addEventListener('click', function(event) {
  const searchContainer = document.querySelector('.search-bar');
  const suggestionsBox = document.getElementById('search-suggestions');
  if (suggestionsBox && suggestionsBox.classList.contains('show') && searchContainer && !searchContainer.contains(event.target)) {
    suggestionsBox.classList.remove('show');
  }
});


function toggleSenderSource() {
    const type = document.getElementById('sender-source-type').value;
    document.getElementById('sender-source-crawl').style.display = type === 'crawl' ? 'block' : 'none';
    document.getElementById('sender-source-manual').style.display = type === 'manual' ? 'block' : 'none';
}

async function startSending() {
    const type = document.getElementById('sender-source-type').value;
    const platform = document.getElementById('sender-platform').value;
    const message = document.getElementById('sender-message').value;
    const statusBadge = document.getElementById('sender-status-badge');
    const logsBox = document.getElementById('sender-logs');
    const statTotal = document.getElementById('sender-stat-total');
    const statSuccess = document.getElementById('sender-stat-success');
    const statFail = document.getElementById('sender-stat-fail');

    if (!message.trim()) {
        alert("لطفاً متن پیام را وارد کنید.");
        return;
    }


    if (platform === 'bale' || platform === 'rubika') {
        try {
            const authRes = await fetch(`api/settings.php?action=get_${platform}_token`);
            const authData = await authRes.json();
            if (authData.status !== 'success') {
                const overlay = document.createElement('div');
                overlay.style.position = 'fixed';
                overlay.style.top = '0';
                overlay.style.left = '0';
                overlay.style.width = '100%';
                overlay.style.height = '100%';
                overlay.style.background = 'rgba(5, 5, 16, 0.85)';
                overlay.style.backdropFilter = 'blur(10px)';
                overlay.style.zIndex = '9999';
                overlay.style.display = 'flex';
                overlay.style.alignItems = 'center';
                overlay.style.justifyContent = 'center';
                
                overlay.innerHTML = `
                    <div style="background: linear-gradient(145deg, rgba(20, 25, 40, 0.9), rgba(10, 15, 25, 0.9)); border: 1px solid rgba(0, 240, 255, 0.2); border-radius: 20px; width: 90%; max-width: 400px; padding: 30px; text-align: center; direction: rtl; box-shadow: 0 20px 50px rgba(0,0,0,0.5); animation: alertPop 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
                        <i class="ph ph-warning-circle" style="font-size: 55px; color: #fbbf24; margin-bottom: 15px; display: inline-block;"></i>
                        <h3 style="color: white; margin-top: 0; font-size: 18px;">نشست منقضی شده</h3>
                        <p style="color: #a0aec0; font-size: 14px; line-height: 1.6; margin-bottom: 25px;">نشست پیام‌رسان بله شما منقضی شده یا هنوز ایجاد نشده است. برای ارسال پیام، ابتدا باید وارد حساب بله شوید.</p>
                        <div style="display: flex; gap: 10px;">
                            <button id="bale-redirect-btn" class="glow-btn" style="flex: 1; width: auto; padding: 12px; font-size: 14px; justify-content: center; margin: 0;">ساخت نشست بله</button>
                            <button id="bale-cancel-btn" style="flex: 1; width: auto; padding: 12px; background: transparent; border: 1px solid rgba(255,255,255,0.3); color: white; border-radius: 30px; font-weight: bold; font-family: inherit; cursor: pointer; transition: 0.3s; font-size: 14px; margin: 0;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">انصراف</button>
                        </div>
                    </div>
                `;
                document.body.appendChild(overlay);
                
                document.getElementById('bale-redirect-btn').onclick = () => {
                    document.body.removeChild(overlay);
                    // Find the gear icon button to switch view
                    const gearBtn = document.querySelector('.nav-item i.ph-gear');
                    if (gearBtn) {
                        switchView('view-settings', gearBtn.parentNode);
                        setTimeout(() => {
                            const sessionsTab = document.getElementById('nav-settings-sessions');
                            if (sessionsTab) sessionsTab.click();
                        }, 50);
                    }
                };
                
                document.getElementById('bale-cancel-btn').onclick = () => {
                    document.body.removeChild(overlay);
                };
                return;
            }
        } catch (e) {
            alert("خطا در بررسی وضعیت نشست بله.");
            return;
        }
    }


    let numbers = [];

    if (type === 'manual') {
        const rawText = document.getElementById('sender-manual-numbers').value;
        numbers = rawText.split('\n').map(n => n.trim()).filter(n => n.length > 5);
        if (numbers.length === 0) {
            alert("لطفاً حداقل یک شماره معتبر وارد کنید.");
            return;
        }
    } else {
        const crawlId = document.getElementById('sender-crawl-list').value;
        if (!crawlId) {
            alert("لطفاً یک کرال را انتخاب کنید.");
            return;
        }
        
        statusBadge.innerText = 'در حال دریافت شماره‌ها...';
        statusBadge.style.color = '#fbbf24';
        
        try {
            const res = await fetch(`api/crawls.php?action=download&format=json&id=${crawlId}`);
            const data = await res.json();
            
            // Extract phones, ignoring "ندارد" or empty
            numbers = data.map(item => item.phone).filter(p => p && p !== "ندارد" && p.length > 5);
            
            if (numbers.length === 0) {
                alert("این کرال هیچ شماره معتبری ندارد.");
                statusBadge.innerText = 'توقف';
                return;
            }
        } catch (e) {
            alert("خطا در دریافت لیست کرال.");
            return;
        }
    }

    statTotal.innerText = numbers.length;
    statSuccess.innerText = '0';
    statFail.innerText = '0';
    logsBox.innerHTML = '';
    
    statusBadge.innerText = 'در حال ارسال...';
    statusBadge.style.color = '#00f0ff';
    
    // Simulate sending process (since backend is just a mock right now)
    let successCount = 0;
    let failCount = 0;
    
    // Fetch sender delay from config
    let currentDelay = 15.0;
    try {
        const configRes = await fetch(`api/crawler_config.php?action=get&platform=${platform}`);
        const configData = await configRes.json();
        if (configData.DELAY_BETWEEN_MESSAGES !== undefined) {
            currentDelay = parseFloat(configData.DELAY_BETWEEN_MESSAGES);
        }
    } catch(e) {}
    
    for (let i = 0; i < numbers.length; i++) {
        const num = numbers[i];
        
        const logLine = document.createElement('div');
        logLine.innerText = `> ارسال به ${num}...`;
        logLine.style.color = 'var(--text-main)';
        logsBox.appendChild(logLine);
        logsBox.scrollTop = logsBox.scrollHeight;
        
        try {
            const res = await fetch(`api/sender.php?platform=${platform}`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ phone_number: num, message: message })
            });
            
            let out = {};
            try { out = await res.json(); } catch(e) {}
            
            if (!res.ok || out.status === 'error' || out.detail) {
                throw new Error(out.detail || out.message || "عدم موفقیت");
            }
            
            logLine.innerText = `> [موفق] ارسال به ${num} انجام شد.`;
            logLine.style.color = '#4ade80';
            successCount++;
            statSuccess.innerText = successCount;
        } catch (e) {
            logLine.innerText = `> [خطا] ارسال به ${num}: ${e.message}`;
            logLine.style.color = '#ff4d4f';
            failCount++;
            statFail.innerText = failCount;
        }
        
        // Apply anti-spam delay
        if (i < numbers.length - 1) {
            const delayLog = document.createElement('div');
            delayLog.innerText = `> صبر برای Anti-Spam (${currentDelay} ثانیه)...`;
            delayLog.style.color = 'var(--text-muted)';
            delayLog.style.fontSize = '12px';
            logsBox.appendChild(delayLog);
            logsBox.scrollTop = logsBox.scrollHeight;
            await new Promise(r => setTimeout(r, currentDelay * 1000));
        }
    }
    
    statusBadge.innerText = 'پایان یافت';
    statusBadge.style.color = '#4ade80';
    const finalLog = document.createElement('div');
    finalLog.innerText = `> پایان عملیات ارسال. موفق: ${successCount}، خطا: ${failCount}`;
    finalLog.style.color = '#00f0ff';
    finalLog.style.fontWeight = 'bold';
    finalLog.style.marginTop = '10px';
    logsBox.appendChild(finalLog);
    logsBox.scrollTop = logsBox.scrollHeight;
    
    showToast("ارسال پیام", "عملیات ارسال پیام به پایان رسید.", "success");
}






async function saveCrawlerConfig(platform, btn) {
  const original = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> ذخیره...';
  
  let payload = {};
  if (platform === 'divar') {
    payload.delay = document.getElementById('config-divar-delay').value;
  } else if (platform === 'bale') {
    payload.delay = document.getElementById('config-bale-delay').value;
  }
  
  try {
    const res = await fetch(`api/crawler_config.php?action=save&platform=${platform}`, {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.status === 'success') {
      alert(data.message);
    } else {
      alert("خطا: " + data.message);
    }
  } catch(e) {
    alert("خطای ارتباط با سرور");
  }
  
  btn.innerHTML = original;
}
