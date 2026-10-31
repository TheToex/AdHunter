
// --- Advanced Custom Select Initialization ---
function initCustomSelects() {
    const selects = document.querySelectorAll('select.custom-select, select.custom-input, select');
    selects.forEach(select => {
        if (select.nextElementSibling && select.nextElementSibling.classList.contains('custom-select-wrapper')) {
            return;
        }
        // Exclude native selects if they don't have custom classes (though we want all of them styled)
        if(!select.classList.contains('custom-select') && !select.classList.contains('custom-input')) return;

        select.style.display = 'none';
        
        const wrapper = document.createElement('div');
        wrapper.className = 'custom-select-wrapper';
        wrapper.style.position = 'relative';
        wrapper.style.width = '100%';
        wrapper.style.marginBottom = select.style.marginBottom;
        wrapper.dir = 'rtl';
        select.style.marginBottom = '0';
        
        const selectedDiv = document.createElement('div');
        selectedDiv.className = 'custom-select-trigger';
        if (select.style.paddingRight) selectedDiv.style.paddingRight = select.style.paddingRight;
        selectedDiv.innerHTML = `<span>${select.options[select.selectedIndex]?.text || ''}</span> <i class="ph ph-caret-down"></i>`;
        
        const optionsDiv = document.createElement('div');
        optionsDiv.className = 'custom-select-options';
        
                const updateTriggerText = () => {
            const currentOpt = select.options[select.selectedIndex];
            const text = currentOpt?.text || '';
            const isPlaceholder = !currentOpt || !currentOpt.value || currentOpt.disabled || currentOpt.hidden;
            const spanEl = selectedDiv.querySelector('span');
            if (spanEl) spanEl.innerText = text;
            if (isPlaceholder) {
                selectedDiv.classList.add('is-placeholder');
            } else {
                selectedDiv.classList.remove('is-placeholder');
            }
        };

        const updateOptions = () => {
            optionsDiv.innerHTML = '';
            Array.from(select.options).forEach((opt, index) => {
                if (!opt.value || opt.disabled || opt.hidden || opt.hasAttribute('disabled') || opt.hasAttribute('hidden')) {
                    return; // Do not add placeholder 'انتخاب کنید' into dropdown list
                }
                const optDiv = document.createElement('div');
                optDiv.className = 'custom-select-option' + (index === select.selectedIndex ? ' selected' : '');
                optDiv.innerText = opt.text;
                optDiv.dataset.value = opt.value;
                optDiv.addEventListener('click', (e) => {
                    e.stopPropagation();
                    select.selectedIndex = index;
                    updateTriggerText();
                    optionsDiv.classList.remove('open');
                    selectedDiv.classList.remove('open');
                    
                    const event = new Event('change', { bubbles: true });
                    select.dispatchEvent(event);
                    
                    Array.from(optionsDiv.children).forEach(c => c.classList.remove('selected'));
                    optDiv.classList.add('selected');
                });
                optionsDiv.appendChild(optDiv);
            });
        };
        
        updateOptions();
        updateTriggerText();
        
        const observer = new MutationObserver(() => {
            updateOptions();
            updateTriggerText();
        });
        observer.observe(select, { childList: true, subtree: true });
        
        selectedDiv.addEventListener('click', (e) => {
            e.stopPropagation();
            document.querySelectorAll('.custom-select-options').forEach(el => {
                if(el !== optionsDiv) el.classList.remove('open');
            });
            document.querySelectorAll('.custom-select-trigger').forEach(el => {
                if(el !== selectedDiv) el.classList.remove('open');
            });
            optionsDiv.classList.toggle('open');
            selectedDiv.classList.toggle('open');
        });
        
        wrapper.appendChild(selectedDiv);
        wrapper.appendChild(optionsDiv);
        select.parentNode.insertBefore(wrapper, select.nextSibling);
    });
    
    document.addEventListener('click', () => {
        document.querySelectorAll('.custom-select-options.open').forEach(el => el.classList.remove('open'));
        document.querySelectorAll('.custom-select-trigger.open').forEach(el => el.classList.remove('open'));
    });
}
document.addEventListener('DOMContentLoaded', initCustomSelects);
// ---------------------------------------------


function dashboardGotoNewCrawl() {
    const crawlerNav = document.querySelector('.sidebar .nav-item:nth-child(3)');
    if(crawlerNav) switchView('view-crawler', crawlerNav);
    
    const newCrawlSub = document.querySelector('[onclick*="switchCrawlerTab(\'new-crawl\'"]');
    if(newCrawlSub) switchCrawlerTab('new-crawl', newCrawlSub);
}

function dashboardGotoSessions() {
    // view-settings is the last nav-item
    const settingsNav = document.querySelector('.sidebar .nav-item:last-child');
    if(settingsNav) switchView('view-settings', settingsNav);
    
    // Switch inner tab to sessions
    switchSettingsTab('sessions');
}


// --- Dashboard Logic ---
async function loadDashboardData() {
  try {
    const res = await fetch('api/crawls.php?action=list');
    const data = await res.json();
    
    if(data.status === 'success') {
      let totalAds = 0;
      data.data.forEach(item => {
        totalAds += parseInt(item.item_count) || 0;
      });
      
      // Animate numbers
      animateNumber('stat-total-ads', totalAds);
      // Placeholder for phones based on 85% success rate for demo purposes
      animateNumber('stat-total-phones', Math.floor(totalAds * 0.85));
      
      const activeTasksCount = Object.keys(activeTasks).filter(k => activeTasks[k].status === 'running').length;
      const actEl = document.getElementById('stat-active-tasks');
      if(actEl) actEl.innerText = activeTasksCount;
      
      // Render recent history
      const recentList = data.data.slice(0, 5);
      const recentContainer = document.getElementById('dashboard-recent-crawls');
      if(recentContainer) {
          if (recentList.length === 0) {
            recentContainer.innerHTML = '<div style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px;">هیچ دیتایی یافت نشد</div>';
          } else {
            recentContainer.innerHTML = '';
            recentList.forEach(item => {
              recentContainer.innerHTML += `
                <div class="dashboard-recent-card" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); padding: 15px 20px; border-radius: 12px; display: flex; justify-content: space-between; align-items: center; gap: 15px; transition: 0.2s;" onmouseover="this.style.background=\"rgba(255,255,255,0.05)\"" onmouseout="this.style.background='rgba(255,255,255,0.02)'">
                  <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="background: rgba(0, 240, 255, 0.1); width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--accent);">
                      <i class="ph ph-robot" style="font-size: 24px;"></i>
                    </div>
                    <div>
                      <div style="color: white; font-weight: bold; font-size: 14px; margin-bottom: 5px;">کاوش: ${item.topic}</div>
                      <div style="color: var(--text-muted); font-size: 11px; display: flex; gap: 15px;">
                        <span><i class="ph ph-clock"></i> ${item.created_at}</span>
                        <span><i class="ph ph-list-dashes"></i> ${item.item_count} رکورد</span>
                      </div>
                    </div>
                  </div>
                  <button class="glow-btn outline green" onclick="window.highlightDbCrawlId = ${item.id}; switchView('view-database', document.querySelectorAll('.sidebar .nav-item')[3]);" style="padding: 6px 15px; font-size: 12px; display: flex; align-items: center; gap: 5px; width: max-content; flex-shrink: 0; white-space: nowrap; ">
                    <i class="ph ph-database"></i> مشاهده در بانک اطلاعاتی
                  </button>
                </div>
              `;
            });
          }
      }
      
      // Render chart
      const dateMap = {};
      const today = new Date();
      for(let i=6; i>=0; i--) {
        const d = new Date(today);
        d.setDate(today.getDate() - i);
        const dateStr = d.toISOString().split('T')[0];
        dateMap[dateStr] = 0;
      }
      
      data.data.forEach(item => {
        const dateStr = item.created_at.split(' ')[0]; // yyyy-mm-dd
        if(dateMap[dateStr] !== undefined) {
          dateMap[dateStr] += parseInt(item.item_count) || 0;
        }
      });
      
      const chartCategories = Object.keys(dateMap).map(d => d.substr(5).replace('-', '/'));
      const chartData = Object.values(dateMap);
      
      renderDashboardChart(chartCategories, chartData);
    }
  } catch(e) {
    console.error(e);
  }
}

async function checkDashboardSession() {
    try {
        const [divarRes, sheypoorRes, baleRes, rubikaRes, whatsappRes] = await Promise.all([
            fetch('api/settings.php?action=get_divar_token').catch(e => null),
            fetch('api/settings.php?action=get_sheypoor_token').catch(e => null),
            fetch('api/settings.php?action=get_bale_token').catch(e => null),
            fetch('api/settings.php?action=get_rubika_token').catch(e => null),
            fetch('api/settings.php?action=get_whatsapp_token').catch(e => null)
        ]);
        
        const parseJson = async (res) => {
            if (!res || !res.ok) return null;
            try { return await res.json(); } catch (e) { return null; }
        };

        const divarData = await parseJson(divarRes);
        const sheypoorData = await parseJson(sheypoorRes);
        const baleData = await parseJson(baleRes);
        const rubikaData = await parseJson(rubikaRes);
        const whatsappData = await parseJson(whatsappRes);
        
        let activeCount = 0;
        let totalCount = 5;
        if (divarData && divarData.status === 'success') activeCount++;
        if (sheypoorData && sheypoorData.status === 'success') activeCount++;
        if (baleData && baleData.status === 'success') activeCount++;
        if (rubikaData && rubikaData.status === 'success') activeCount++;
        if (whatsappData && whatsappData.status === 'success') activeCount++;
        
        const text = document.getElementById('stat-token-text');
        const iconBg = document.getElementById('stat-token-icon-bg');
        const card = document.getElementById('stat-token-card');
        
        if (text) text.innerText = activeCount + ' از ' + totalCount + ' فعال';
        
        if (activeCount === totalCount) {
            if(card) card.style.borderColor = 'rgba(74, 222, 128, 0.3)';
            if(iconBg) { iconBg.style.background = 'rgba(74, 222, 128, 0.1)'; iconBg.style.color = '#4ade80'; }
            if(text) text.style.color = '#4ade80';
        } else if (activeCount > 0) {
            if(card) card.style.borderColor = 'rgba(250, 204, 21, 0.3)';
            if(iconBg) { iconBg.style.background = 'rgba(250, 204, 21, 0.1)'; iconBg.style.color = '#facc15'; }
            if(text) text.style.color = '#facc15';
        } else {
            if(card) card.style.borderColor = 'rgba(255, 77, 79, 0.3)';
            if(iconBg) { iconBg.style.background = 'rgba(255, 77, 79, 0.1)'; iconBg.style.color = '#ff4d4f'; }
            if(text) text.style.color = '#ff4d4f';
        }
    } catch(e) {
        console.error("Dashboard session check failed", e);
        const text = document.getElementById('stat-token-text');
        if (text) text.innerText = 'خطا در بررسی';
    }
}

function animateNumber(id, end) {
  const el = document.getElementById(id);
  if(!el) return;
  let start = 0;
  const duration = 1500;
  const stepTime = 20;
  const steps = duration / stepTime;
  const inc = end / steps;
  const timer = setInterval(() => {
    start += inc;
    if(start >= end) {
      clearInterval(timer);
      el.innerText = end.toLocaleString('en-US');
    } else {
      el.innerText = Math.floor(start).toLocaleString('en-US');
    }
  }, stepTime);
}

function renderDashboardChart(categories, data) {
  if (typeof ApexCharts === 'undefined') return;
  const options = {
    series: [{
      name: 'رکوردهای جمع‌آوری شده',
      data: data
    }],
    chart: {
      type: 'area',
      height: 250,
      toolbar: { show: false },
      fontFamily: 'inherit',
      background: 'transparent'
    },
    colors: ['#00f0ff'],
    fill: {
      type: 'gradient',
      gradient: {
        shadeIntensity: 1,
        opacityFrom: 0.4,
        opacityTo: 0.05,
        stops: [0, 100]
      }
    },
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 3 },
    xaxis: {
      categories: categories,
      labels: { style: { colors: 'rgba(255,255,255,0.5)' } },
      axisBorder: { show: false },
      axisTicks: { show: false }
    },
    yaxis: {
      labels: { style: { colors: 'rgba(255,255,255,0.5)' } },
    },
    grid: {
      borderColor: 'rgba(255,255,255,0.05)',
      strokeDashArray: 4,
      yaxis: { lines: { show: true } }
    },
    theme: { mode: 'dark' }
  };

  const el = document.querySelector("#dashboard-activity-chart");
  if(el) {
    el.innerHTML = '';
    const chart = new ApexCharts(el, options);
    chart.render();
  }
}


// --- Custom Alert Override ---
window.alert = function(msg, fromPopState = false) {
  const modal = document.getElementById('custom-alert-modal');
  const msgBox = document.getElementById('custom-alert-msg');
  if(modal && msgBox) {
    msgBox.innerText = msg;
    modal.style.display = 'flex';
    modal.classList.add('show');
    if (!fromPopState) {
        history.pushState({ customAlertOpen: true }, "");
    }
  } else {
    console.warn("Alert:", msg);
  }
};

let confirmResolve = null;

function customConfirm(msg, options = {}) {
  let fromPopState = false;
  let opts = {};
  if (typeof options === 'boolean') {
    fromPopState = options;
  } else if (typeof options === 'object' && options !== null) {
    opts = options;
    fromPopState = !!options.fromPopState;
  }

  return new Promise(resolve => {
    confirmResolve = resolve;
    const modal = document.getElementById('custom-confirm-modal');
    const msgBox = document.getElementById('custom-confirm-msg');
    const card = document.getElementById('custom-confirm-card');
    const headerTitle = document.getElementById('custom-confirm-header-title');
    const headerIcon = document.getElementById('custom-confirm-header-icon');
    const iconWrapper = document.getElementById('custom-confirm-icon-wrapper');
    const iconEl = document.getElementById('custom-confirm-icon');
    const btnOk = document.getElementById('custom-confirm-btn-ok');
    const btnCancel = document.getElementById('custom-confirm-btn-cancel');

    if (modal && msgBox) {
      msgBox.innerText = msg;

      // Smart detection based on message if type is not explicitly set
      const isDelete = opts.type === 'delete' || (!opts.type && (msg.includes('حذف') || msg.includes('Delete')));
      const isRestore = opts.type === 'restore' || (!opts.type && (msg.includes('بازگردانی') || msg.includes('Restore')));
      const isBackup = opts.type === 'backup' || (!opts.type && (msg.includes('پشتیبان') || msg.includes('بکاپ') || msg.includes('Backup')));

      let defaultTitle = 'SYSTEM CONFIRMATION';
      let defaultHeaderIcon = 'ph-info';
      let defaultIcon = 'ph-question';
      let defaultColor = '#00f0ff';
      let defaultOkText = 'تایید';
      let defaultOkClass = 'glow-btn';

      if (isDelete) {
        defaultTitle = 'SYSTEM WARNING';
        defaultHeaderIcon = 'ph-warning';
        defaultIcon = 'ph-trash';
        defaultColor = '#ff4d4f';
        defaultOkText = 'حذف کن';
        defaultOkClass = 'glow-btn red';
      } else if (isRestore) {
        defaultTitle = 'BACKUP RESTORE';
        defaultHeaderIcon = 'ph-arrows-clockwise';
        defaultIcon = 'ph-arrows-clockwise';
        defaultColor = 'var(--accent)';
        defaultOkText = 'تایید و بازگردانی';
        defaultOkClass = 'glow-btn';
      } else if (isBackup) {
        defaultTitle = 'BACKUP EXPORT';
        defaultHeaderIcon = 'ph-hard-drives';
        defaultIcon = 'ph-archive-box';
        defaultColor = 'var(--accent)';
        defaultOkText = 'دانلود پشتیبان';
        defaultOkClass = 'glow-btn';
      }

      const title = opts.title || defaultTitle;
      const hIcon = opts.headerIcon || defaultHeaderIcon;
      const icon = opts.icon || defaultIcon;
      const color = opts.iconColor || defaultColor;
      const okText = opts.confirmText || defaultOkText;
      const cancelText = opts.cancelText || 'انصراف';
      const okClass = opts.confirmClass || defaultOkClass;

      if (headerTitle) headerTitle.innerText = title;
      if (headerIcon) {
        headerIcon.className = `ph ${hIcon}`;
        headerIcon.style.color = color;
      }
      if (iconEl) {
        iconEl.className = `ph ${icon}`;
        iconEl.style.color = color;
      }
      if (iconWrapper) {
        iconWrapper.style.background = isDelete ? 'rgba(255, 77, 79, 0.12)' : 'rgba(0, 240, 255, 0.12)';
        iconWrapper.style.borderColor = isDelete ? 'rgba(255, 77, 79, 0.3)' : 'rgba(0, 240, 255, 0.3)';
      }
      if (card) {
        if (isDelete) {
          card.style.background = 'linear-gradient(145deg, rgba(30, 20, 20, 0.95), rgba(15, 10, 15, 0.95))';
          card.style.borderColor = 'rgba(255, 77, 79, 0.3)';
          card.style.boxShadow = '0 20px 50px rgba(0, 0, 0, 0.5), 0 0 30px rgba(255, 77, 79, 0.15)';
        } else {
          card.style.background = 'linear-gradient(145deg, rgba(15, 23, 42, 0.95), rgba(10, 15, 25, 0.95))';
          card.style.borderColor = 'rgba(0, 240, 255, 0.3)';
          card.style.boxShadow = '0 20px 50px rgba(0, 0, 0, 0.5), 0 0 30px rgba(0, 240, 255, 0.15)';
        }
      }
      if (btnOk) {
        btnOk.innerText = okText;
        btnOk.className = okClass;
      }
      if (btnCancel) {
        btnCancel.innerText = cancelText;
      }

      modal.style.display = 'flex';
      modal.classList.add('show');
      if (!fromPopState) {
        history.pushState({ customConfirmOpen: true }, "");
      }
    } else {
      resolve(confirm(msg));
    }
  });
}

function closeCustomConfirm(result, fromPopState = false) {
  const modal = document.getElementById('custom-confirm-modal');
  if(modal) {
      modal.style.display = 'none';
      modal.classList.remove('show');
  }
  if(confirmResolve) {
    confirmResolve(result);
    confirmResolve = null;
  }
  if (!fromPopState && history.state && history.state.customConfirmOpen) {
      history.back();
  }
}

function closeCustomAlert(fromPopState = false) {
  const modal = document.getElementById('custom-alert-modal');
  if(modal) {
      modal.style.display = 'none';
      modal.classList.remove('show');
  }
  if (!fromPopState && history.state && history.state.customAlertOpen) {
      history.back();
  }
}


// --- SPA Navigation ---
function switchView(viewId, element, fromPopState = false) {
  let sidebarClosedByUs = false;
  if (window.innerWidth <= 768 && typeof toggleMobileSidebar === 'function') {
      const sidebar = document.querySelector('.sidebar');
      if (sidebar && sidebar.classList.contains('open')) {
          toggleMobileSidebar(true);
          sidebarClosedByUs = true;
      }
  }

  if (!fromPopState) {
    if (sidebarClosedByUs) {
      history.replaceState({ action: 'switchView', viewId: viewId }, "");
    } else {
      history.pushState({ action: 'switchView', viewId: viewId }, "");
    }
  }

  localStorage.setItem("activeView", viewId);
  // Hide all views
  document.querySelectorAll('.page-view').forEach(el => {
    el.classList.remove('active');
    el.style.display = ''; // Clear inline styles
  });
  
  // Show target view
  document.getElementById(viewId).classList.add('active');
  
  if (viewId === 'view-dashboard') {
    // Fix ApexCharts stretching bug when returning from display:none
    window.dispatchEvent(new Event('resize'));
    checkDashboardSession();
  }
  if (viewId === 'view-database') {
    loadDatabaseCrawls();
  }
  if (viewId === 'view-sender') {
    loadCompletedCrawls();
  }
  
  // Update sidebar active class
  document.querySelectorAll('.sidebar .nav-item').forEach(el => {
    el.classList.remove('active');
  });
  if(element) element.classList.add('active');
}

const commonOptions = {
  chart: { toolbar: { show: false }, foreColor: '#64748b', fontFamily: 'inherit' },
  grid: { borderColor: 'rgba(255,255,255,0.05)', strokeDashArray: 4 },
  theme: { mode: 'dark' },
  tooltip: { theme: 'dark' }
};

// 1. About Data


// 2. Recent Data


// 3. Analyze Dates


// 4. Active Users


// 6. Action Traffic


// 8. Recent Defect


// 9. Applications


// API Connectors
async function startCrawler() {
  const statusEl = document.getElementById('status-msg');
  statusEl.innerText = 'در حال ارتباط با کاوشگر...';
  try {
    const res = await fetch('api/crawler.php?action=start', { method: 'POST' });
    const data = await res.json();
    statusEl.innerText = '✅ ' + data.message;
    statusEl.style.color = '#00f0ff';
  } catch (e) {
    statusEl.innerText = '❌ خطا: ارتباط با کاوشگر برقرار نشد';
    statusEl.style.color = '#ff4d4f';
  }
}

async function startSender() {
  const statusEl = document.getElementById('status-msg');
  statusEl.innerText = 'در حال ارتباط با ارسال‌کننده...';
  try {
    const res = await fetch('api/sender.php?platform=rubika', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ phone_number: "09120000000", message: "Test message" })
    });
    const data = await res.json();
    statusEl.innerText = '✅ ' + data.message;
    statusEl.style.color = '#00f0ff';
  } catch (e) {
    statusEl.innerText = '❌ خطا: ارتباط با سرور ارسال برقرار نشد';
    statusEl.style.color = '#ff4d4f';
  }
}



// --- Crawler Functions ---

// --- Crawler Functions & Task Management ---
let activeTasks = {};
let currentSelectedTask = null;

function switchCrawlerTab(tabId, element, fromPopState = false) {
  if (!fromPopState) {
    history.pushState({ action: 'switchCrawlerTab', tabId: tabId }, "");
  }
  document.getElementById('tab-new-crawl').style.display = 'none';
  document.getElementById('tab-all-crawls').style.display = 'none';
  document.getElementById('tab-running-crawls').style.display = 'none';
  
  if (tabId === 'new-crawl') {
    document.getElementById('tab-' + tabId).style.display = 'flex';
  } else {
    document.getElementById('tab-' + tabId).style.display = 'block';
  }
  
  document.getElementById('view-crawler').querySelectorAll('.inner-nav-item').forEach(el => el.classList.remove('active'));
  if(element) element.classList.add('active');
}

// ==========================================
// --- Dual-Tab Monitor Controller (GUI & Terminal) ---
// ==========================================
let lastSenderLogsText = '';
let lastSenderTaskId = null;
let lastCrawlerLogsText = '';
let lastCrawlerTaskId = null;

function switchMonitorTab(section, tabType) {
  const guiBtn = document.getElementById(`tab-btn-${section}-gui`);
  const termBtn = document.getElementById(`tab-btn-${section}-terminal`);
  const guiBox = document.getElementById(`${section}-gui-container`);
  const termBox = document.getElementById(`${section}-terminal-container`);
  
  if (tabType === 'gui') {
    if (guiBtn) guiBtn.classList.add('active');
    if (termBtn) termBtn.classList.remove('active');
    if (guiBox) guiBox.style.display = 'flex';
    if (termBox) termBox.style.display = 'none';
    
    // Refresh GUI contents immediately without losing data
    if (section === 'crawler') {
      const termLogs = document.getElementById('crawler-logs')?.innerText || '';
      const effectiveLogs = (lastCrawlerLogsText && lastCrawlerLogsText.length > 20)
        ? lastCrawlerLogsText 
        : (termLogs.includes('>') && !termLogs.includes('سامانه کاوش آماده') ? termLogs : '');
      const tid = (typeof currentSelectedTask !== 'undefined' && currentSelectedTask) ? currentSelectedTask : lastCrawlerTaskId;
      updateCrawlerGUI(tid, effectiveLogs);
    } else if (section === 'sender') {
      const termLogs = document.getElementById('sender-logs')?.innerText || '';
      const effectiveLogs = (lastSenderLogsText && lastSenderLogsText.length > 20) 
        ? lastSenderLogsText 
        : (termLogs.includes('>') && !termLogs.includes('سیستم ارسال پیام آماده است') ? termLogs : '');
      updateSenderGUI(lastSenderTaskId, effectiveLogs);
    }
  } else {
    if (guiBtn) guiBtn.classList.remove('active');
    if (termBtn) termBtn.classList.add('active');
    if (guiBox) guiBox.style.display = 'none';
    if (termBox) {
      termBox.style.display = 'flex';
      const logs = document.getElementById(`${section}-logs`);
      if (logs) logs.scrollTop = logs.scrollHeight;
    }
  }
  try {
    localStorage.setItem(`monitor_tab_${section}`, tabType);
  } catch(e) {}
}

function initMonitorTabs() {
  const crawlerPref = localStorage.getItem('monitor_tab_crawler') || 'gui';
  switchMonitorTab('crawler', crawlerPref);

  const senderPref = localStorage.getItem('monitor_tab_sender') || 'gui';
  switchMonitorTab('sender', senderPref);
}

function updateCrawlerGUI(taskId, rawLogs) {
  const emptyEl = document.getElementById('crawler-gui-empty');
  const contentEl = document.getElementById('crawler-gui-content');
  const livePill = document.getElementById('crawler-live-status-pill');
  const clearBtn = document.getElementById('btn-header-clear-crawler');
  if (!emptyEl || !contentEl) return;

  if (taskId) lastCrawlerTaskId = taskId;
  if (rawLogs && rawLogs.length > 10) lastCrawlerLogsText = rawLogs;

  let task = (taskId && activeTasks[taskId]) ? activeTasks[taskId] : null;
  let logsText = rawLogs || (task ? task.rawLogs : '') || lastCrawlerLogsText;
  if (!logsText && document.getElementById('crawler-logs')) {
    const term = document.getElementById('crawler-logs').innerText;
    if (term && term.length > 20 && !term.includes('سامانه کاوش آماده به کار است')) {
      logsText = term;
    }
  }

  if (!task && logsText) {
    task = {
      name: taskId ? (taskId.includes('divar') ? 'کاوش دیوار' : taskId.includes('sheypoor') ? 'کاوش شیپور' : 'کاوش آگهی‌ها') : 'کاوش آگهی‌ها',
      status: logsText.includes('[System] Crawling finished') ? 'finished' : (logsText.includes('failed') ? 'error' : 'idle')
    };
  }

  if (clearBtn) {
    if (logsText && (logsText.includes('finished') || logsText.includes('failed') || logsText.includes('stopped') || (task && task.status !== 'running'))) {
      clearBtn.style.display = 'inline-flex';
    } else {
      clearBtn.style.display = 'none';
    }
  }

  if (!logsText && (!task || !taskId)) {
    emptyEl.style.display = 'flex';
    contentEl.style.display = 'none';
    if (livePill) livePill.style.display = 'none';
    const nameEl = document.getElementById('current-task-name');
    if (nameEl) nameEl.innerText = 'هیچکدام';
    if (clearBtn) clearBtn.style.display = 'none';
    return;
  }

  emptyEl.style.display = 'none';
  contentEl.style.display = 'flex';
  if (livePill) livePill.style.display = 'inline-flex';

  const lines = logsText ? logsText.trim().split('\n') : [];

  // 1. Detect platform, keyword, city, maxPages, delay
  let platform = 'دیوار';
  let isSheypoor = task.name.includes('شیپور') || logsText.includes('Sheypoor');
  if (isSheypoor) platform = 'شیپور';

  let keyword = '';
  let city = 'تهران';
  let maxPages = 1;
  let delay = 1.5;

  const startMatch = logsText.match(/Starting (?:Divar|Sheypoor) crawler for keyword:\s*(.*?)\s*\|\s*City:\s*(.*?)\s*\(Pages:\s*(\d+)\)\s*\|\s*Delay:\s*([\d\.]+)s/i);
  if (startMatch) {
    keyword = startMatch[1].trim();
    city = startMatch[2].trim();
    maxPages = parseInt(startMatch[3]) || 1;
    delay = parseFloat(startMatch[4]) || 1.5;
  } else {
    // Fallback parsing from task.name
    keyword = task.name.replace(/^کاوش (?:شیپور|دیوار):\s*/, '').split(' در ')[0] || '-';
    if (task.name.includes(' در ')) {
      city = task.name.split(' در ')[1] || 'تهران';
    }
  }

  // Update hero banner
  const platformBadge = document.getElementById('crawler-gui-platform-badge');
  const platformText = document.getElementById('crawler-gui-platform-text');
  const titleEl = document.getElementById('crawler-gui-title');
  const subtitleEl = document.getElementById('crawler-gui-subtitle');

  if (platformText) platformText.innerText = platform;
  if (platformBadge) {
    if (isSheypoor) {
      platformBadge.style.color = '#00f0ff';
      platformBadge.style.borderColor = 'rgba(0, 240, 255, 0.4)';
      platformBadge.style.background = 'rgba(0, 240, 255, 0.12)';
      platformBadge.innerHTML = `<i class="ph ph-storefront"></i> <span>شیپور</span>`;
    } else {
      platformBadge.style.color = '#ef4444';
      platformBadge.style.borderColor = 'rgba(239, 68, 68, 0.4)';
      platformBadge.style.background = 'rgba(239, 68, 68, 0.12)';
      platformBadge.innerHTML = `<i class="ph ph-squares-four"></i> <span>دیوار</span>`;
    }
  }

  if (titleEl) titleEl.innerText = `کاوش ${platform}: «${keyword}»`;
  if (subtitleEl) subtitleEl.innerText = `شهر: ${city} | هدف: ${maxPages} صفحه | تأخیر: ${delay} ثانیه`;

  // 2. Scan lines for progress and counts
  let currentPage = 1;
  let totalAds = 0;
  let phoneDone = 0;
  let phoneTotal = 0;
  let savedCount = 0;
  let isFinished = logsText.includes('[System] Crawling finished successfully!');
  let isNoResults = logsText.includes('[System] Crawling finished with no results!');
  let isFailed = logsText.includes('[System] Crawling failed!') || task.status === 'error';
  let isStopped = task.status === 'stopped';

  for (const line of lines) {
    const pageMatch = line.match(/(?:Fetching page|Fetch page)\s*(\d+)\/(\d+)/i);
    if (pageMatch) {
      currentPage = parseInt(pageMatch[1]);
      maxPages = parseInt(pageMatch[2]);
    }
    const foundMatch = line.match(/Found (\d+) listings total/i);
    if (foundMatch) totalAds = parseInt(foundMatch[1]);

    const phoneMatch = line.match(/Phone lookup (\d+)\/(\d+) done/i);
    if (phoneMatch) {
      phoneDone = parseInt(phoneMatch[1]);
      phoneTotal = parseInt(phoneMatch[2]);
    }
    const savedMatch = line.match(/Saved (\d+) items to MySQL/i);
    if (savedMatch) savedCount = parseInt(savedMatch[1]);
  }

  // 3. Status Tag & Dot
  const statusDot = document.getElementById('crawler-gui-status-dot');
  const statusText = document.getElementById('crawler-gui-status-text');
  const stepText = document.getElementById('crawler-gui-progress-step');
  const percentEl = document.getElementById('crawler-gui-progress-percent');
  const progressBar = document.getElementById('crawler-gui-progress-bar');

  let percent = 5;
  if (isFinished) {
    percent = 100;
    if (statusDot) { statusDot.className = 'gui-pulse-indicator success'; }
    if (statusText) { statusText.innerText = 'تکمیل شد'; statusText.style.color = '#4ade80'; }
    if (stepText) { stepText.innerText = 'عملیات کاوش و ذخیره‌سازی با موفقیت پایان یافت.'; }
    if (livePill) {
      livePill.innerHTML = `<i class="ph ph-check-circle" style="color: #4ade80;"></i> پایان موفق`;
      livePill.style.color = '#4ade80';
      livePill.style.borderColor = 'rgba(74, 222, 128, 0.4)';
    }
  } else if (isNoResults) {
    percent = 100;
    if (statusDot) { statusDot.className = 'gui-pulse-indicator idle'; }
    if (statusText) { statusText.innerText = 'بدون نتیجه'; statusText.style.color = '#fbbf24'; }
    if (stepText) { stepText.innerText = 'هیچ آگهی مرتبطی یافت نشد.'; }
    if (livePill) {
      livePill.innerHTML = `<i class="ph ph-info"></i> بدون نتیجه`;
      livePill.style.color = '#fbbf24';
    }
  } else if (isStopped) {
    if (statusDot) { statusDot.className = 'gui-pulse-indicator danger'; }
    if (statusText) { statusText.innerText = 'متوقف شد'; statusText.style.color = '#ff4d4f'; }
    if (stepText) { stepText.innerText = 'تسک توسط کاربر متوقف گردید.'; }
    if (livePill) {
      livePill.innerHTML = `<i class="ph ph-stop-circle" style="color: #ff4d4f;"></i> متوقف شد`;
      livePill.style.color = '#ff4d4f';
    }
  } else if (isFailed) {
    if (statusDot) { statusDot.className = 'gui-pulse-indicator danger'; }
    if (statusText) { statusText.innerText = 'خطا در اجرا'; statusText.style.color = '#ff4d4f'; }
    if (stepText) { stepText.innerText = 'پردازش کاوش با خطای سرور یا مسدودی متوقف شد.'; }
    if (livePill) {
      livePill.innerHTML = `<i class="ph ph-x-circle" style="color: #ff4d4f;"></i> خطا در اجرا`;
      livePill.style.color = '#ff4d4f';
    }
  } else {
    // Running
    if (phoneTotal > 0) {
      percent = Math.min(95, 30 + Math.round((phoneDone / phoneTotal) * 65));
      if (stepText) stepText.innerText = `در حال دریافت شماره‌های تماس (${phoneDone} از ${phoneTotal})...`;
    } else if (maxPages > 0) {
      percent = Math.min(30, Math.round((currentPage / maxPages) * 30));
      if (stepText) stepText.innerText = `در حال دریافت لیست آگهی‌ها (صفحه ${currentPage} از ${maxPages})...`;
    }
    if (statusDot) { statusDot.className = 'gui-pulse-indicator'; }
    if (statusText) { statusText.innerText = 'در حال کاوش...'; statusText.style.color = 'var(--accent)'; }
    if (livePill) {
      livePill.innerHTML = `<span class="gui-pulse-indicator"></span> در حال اجرا`;
      livePill.style.color = 'var(--accent)';
      livePill.style.borderColor = 'rgba(0, 240, 255, 0.3)';
    }
  }

  if (percentEl) percentEl.innerText = `${percent}%`;
  if (progressBar) progressBar.style.width = `${percent}%`;

  // 4. Update KPI stat cards
  const statAds = document.getElementById('crawler-gui-stat-ads');
  const statPhones = document.getElementById('crawler-gui-stat-phones');
  const statPages = document.getElementById('crawler-gui-stat-pages');
  const statSaved = document.getElementById('crawler-gui-stat-saved');

  if (statAds) statAds.innerText = totalAds.toLocaleString('fa-IR');
  if (statPhones) statPhones.innerText = phoneDone.toLocaleString('fa-IR');
  if (statPages) statPages.innerText = `${currentPage} از ${maxPages}`;
  if (statSaved) statSaved.innerText = (savedCount || (isFinished ? totalAds : 0)).toLocaleString('fa-IR');

  // 5. Update Activity Feed
  const feedList = document.getElementById('crawler-gui-feed-list');
  const eventCountEl = document.getElementById('crawler-gui-event-count');
  if (feedList) {
    let feedItems = [];
    for (let i = 0; i < lines.length; i++) {
      const l = lines[i];
      if (l.includes('Starting')) {
        feedItems.push({
          icon: 'ph ph-rocket-launch',
          title: `شروع کاوش ${platform}`,
          desc: `کلیدواژه: ${keyword} در ${city}`,
          type: 'info'
        });
      } else if (l.includes('Fetching page') || l.includes('Fetch page')) {
        const m = l.match(/(\d+)\/(\d+)/);
        feedItems.push({
          icon: 'ph ph-browsers',
          title: `بررسی صفحه ${m ? m[1] : ''}`,
          desc: `دریافت لیست اولیه آگهی‌ها`,
          type: 'info'
        });
      } else if (l.includes('listings total')) {
        feedItems.push({
          icon: 'ph ph-magnifying-glass-plus',
          title: `یافتن آگهی‌های منطبق`,
          desc: l.replace(/^.*?Found\s*/, ''),
          type: 'purple'
        });
      } else if (l.includes('Phone lookup') && (i === lines.length - 1 || i % 4 === 0)) {
        const m = l.match(/Phone lookup (\d+)\/(\d+)/);
        feedItems.push({
          icon: 'ph ph-phone',
          title: `استخراج شماره تماس`,
          desc: m ? `دریافت شماره ${m[1]} از ${m[2]}` : l,
          type: 'success'
        });
      } else if (l.includes('Saved') && l.includes('MySQL')) {
        feedItems.push({
          icon: 'ph ph-database',
          title: `ذخیره‌سازی در پایگاه داده`,
          desc: l.replace(/^.*?Saved\s*/, ''),
          type: 'success'
        });
      } else if (l.includes('[WARNING]')) {
        feedItems.push({
          icon: 'ph ph-warning',
          title: `هشدار سیستم`,
          desc: l.replace(/^.*?\[WARNING\]\s*/, ''),
          type: 'warning'
        });
      } else if (l.includes('[ERROR]') || l.includes('failed')) {
        feedItems.push({
          icon: 'ph ph-x-circle',
          title: `خطا در پردازش`,
          desc: l.replace(/^.*?\[ERROR\]\s*/, ''),
          type: 'danger'
        });
      } else if (l.includes('finished successfully')) {
        feedItems.push({
          icon: 'ph ph-check-circle',
          title: `پایان پیروزمندانه کاوش`,
          desc: `تمام داده‌ها استخراج و در دیتابیس نهایی شدند`,
          type: 'success'
        });
      }
    }

    if (feedItems.length === 0) {
      if (feedList.dataset.feedSig !== 'empty') {
        feedList.dataset.feedSig = 'empty';
        feedList.innerHTML = `<div style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px 0;">در حال انتظار برای ثبت رویدادها...</div>`;
      }
    } else {
      const recent = feedItems.slice(-12).reverse();
      const sig = recent.map(r => `${r.type}:${r.title}:${r.desc}`).join('|');
      if (feedList.dataset.feedSig !== sig) {
        feedList.dataset.feedSig = sig;
        feedList.innerHTML = recent.map(item => `
          <div class="gui-feed-item ${item.type}">
            <div style="display: flex; align-items: center; gap: 10px;">
              <i class="${item.icon}" style="font-size: 16px; color: ${item.type === 'success' ? '#4ade80' : item.type === 'danger' ? '#ff4d4f' : item.type === 'warning' ? '#fbbf24' : item.type === 'purple' ? '#c084fc' : 'var(--accent)'};"></i>
              <div>
                <div style="font-weight: bold; color: white; font-size: 13px;">${item.title}</div>
                <div style="color: var(--text-muted); font-size: 11px; margin-top: 2px;">${item.desc}</div>
              </div>
            </div>
          </div>
        `).join('');
      }
    }

    if (eventCountEl) {
      eventCountEl.innerText = `${feedItems.length} رویداد`;
    }
  }
}

function updateSenderGUI(taskId, rawLogs) {
  const emptyEl = document.getElementById('sender-gui-empty');
  const contentEl = document.getElementById('sender-gui-content');
  const statusBadge = document.getElementById('sender-status-badge');
  const clearBtn = document.getElementById('btn-clear-sender');
  const headerClearBtn = document.getElementById('btn-header-clear-sender');
  if (!emptyEl || !contentEl) return;

  if (taskId) lastSenderTaskId = taskId;
  if (rawLogs && rawLogs.length > 10) lastSenderLogsText = rawLogs;

  const task = (taskId && activeTasks[taskId]) ? activeTasks[taskId] : null;
  let targetTask = task;
  if (!targetTask) {
    for (let id in activeTasks) {
      if (activeTasks[id] && activeTasks[id].type === 'sender') {
        targetTask = activeTasks[id];
        taskId = id;
        lastSenderTaskId = id;
        break;
      }
    }
  }

  let logsText = rawLogs || (targetTask ? (targetTask.rawLogs || (targetTask.logs ? targetTask.logs.join('\n') : '')) : '') || lastSenderLogsText;
  if (!logsText && document.getElementById('sender-logs')) {
    const term = document.getElementById('sender-logs').innerText;
    if (term && term.length > 20 && !term.includes('سیستم ارسال پیام آماده است')) {
      logsText = term;
    }
  }

  if (!targetTask && logsText) {
    const isFin = logsText.includes('عملیات ارسال به پایان رسید') || logsText.includes('[System] Sending finished');
    const isStp = logsText.includes('متوقف شد') || logsText.includes('توسط کاربر متوقف');
    const isErr = logsText.includes('[System] Sending failed');
    targetTask = {
      name: 'ارسال گروهی پیام',
      type: 'sender',
      status: isFin ? 'finished' : (isStp ? 'stopped' : (isErr ? 'error' : 'idle')),
      rawLogs: logsText
    };
  }

  if (!targetTask && !logsText) {
    emptyEl.style.display = 'flex';
    contentEl.style.display = 'none';
    if (statusBadge) {
      statusBadge.innerText = 'آماده کار';
      statusBadge.style.color = 'var(--text-muted)';
    }
    if (clearBtn) clearBtn.style.display = 'none';
    if (headerClearBtn) headerClearBtn.style.display = 'none';
    return;
  }

  emptyEl.style.display = 'none';
  contentEl.style.display = 'flex';

  const lines = logsText.trim().split('\n');

  // 1. Detect platform
  let platform = 'روبیکا';
  if (logsText.includes('on bale') || logsText.includes('بله') || (targetTask && targetTask.name.includes('بله'))) {
    platform = 'بله';
  } else if (logsText.includes('on whatsapp') || logsText.includes('واتساپ') || (targetTask && targetTask.name.includes('واتساپ'))) {
    platform = 'واتساپ';
  }

  const pBadge = document.getElementById('sender-gui-platform-badge');
  const pText = document.getElementById('sender-gui-platform-text');
  if (pText) pText.innerText = platform;
  if (pBadge) {
    if (platform === 'بله') {
      pBadge.style.color = '#38bdf8';
      pBadge.style.borderColor = 'rgba(56, 189, 248, 0.4)';
      pBadge.style.background = 'rgba(56, 189, 248, 0.12)';
      pBadge.innerHTML = `<i class="ph ph-chat-circle-dots"></i> <span>بله</span>`;
    } else if (platform === 'واتساپ') {
      pBadge.style.color = '#22c55e';
      pBadge.style.borderColor = 'rgba(34, 197, 94, 0.4)';
      pBadge.style.background = 'rgba(34, 197, 94, 0.12)';
      pBadge.innerHTML = `<i class="ph ph-whatsapp-logo"></i> <span>واتساپ</span>`;
    } else {
      pBadge.style.color = '#a855f7';
      pBadge.style.borderColor = 'rgba(168, 85, 247, 0.4)';
      pBadge.style.background = 'rgba(168, 85, 247, 0.12)';
      pBadge.innerHTML = `<i class="ph ph-chat-teardrop-text"></i> <span>روبیکا</span>`;
    }
  }

  // 2. Counts and parsing
  let totalCount = null;
  let successCount = 0;
  let failCount = 0;
  let filteredCount = 0;
  let antiSpamSec = null;
  let isFinished = logsText.includes('عملیات ارسال به پایان رسید') || logsText.includes('[System] Sending finished');
  let isFailed = logsText.includes('[System] Sending failed!') || (targetTask && targetTask.status === 'error');
  let isStopped = (targetTask && targetTask.status === 'stopped') || logsText.includes('متوقف شد') || logsText.includes('توسط کاربر متوقف');

  // Toggle clear buttons when task is stopped or finished
  if (clearBtn) {
    clearBtn.style.display = (isFinished || isStopped || isFailed) ? 'flex' : 'none';
  }
  if (headerClearBtn) {
    headerClearBtn.style.display = (isFinished || isStopped || isFailed) ? 'inline-flex' : 'none';
  }

  let recipientsFeed = [];

  for (let i = 0; i < lines.length; i++) {
    const line = lines[i];

    const matchBulk = line.match(/(?:Sending bulk to|ارسال گروهی به)\s*(\d+)\s*(?:numbers|شماره|مخاطب)/i);
    if (matchBulk) totalCount = parseInt(matchBulk[1]);

    const filterMatch = line.match(/تعداد\s*(\d+)\s*شماره نامعتبر/);
    if (filterMatch) filteredCount = parseInt(filterMatch[1]);

    if (line.includes('[موفق]')) {
      successCount++;
      const ph = line.match(/09\d{9}/);
      recipientsFeed.push({
        phone: ph ? ph[0] : 'شماره کاربر',
        status: 'success',
        text: 'ارسال با موفقیت انجام شد'
      });
    } else if (line.includes('[خطا]')) {
      failCount++;
      const ph = line.match(/09\d{9}/) || line.match(/ارسال به (.*?):/);
      const reasonMatch = line.match(/:\s*(.*)$/);
      recipientsFeed.push({
        phone: ph ? (ph[1] || ph[0]) : 'شماره کاربر',
        status: 'fail',
        text: reasonMatch ? reasonMatch[1] : 'خطا در ارسال پیام'
      });
    }

    const spamMatch = line.match(/صبر برای Anti-Spam:\s*(\d+)\s*ثانیه/);
    if (spamMatch) {
      if (i >= lines.length - 3 && !isFinished && !isStopped) {
        antiSpamSec = parseInt(spamMatch[1]);
      }
    }
  }

  // 3. Anti-Spam Box Update
  const antiSpamBox = document.getElementById('sender-gui-antispam-box');
  if (antiSpamBox) {
    if (antiSpamSec !== null && antiSpamSec > 0) {
      antiSpamBox.style.background = 'rgba(251, 191, 36, 0.18)';
      antiSpamBox.style.borderColor = 'rgba(251, 191, 36, 0.5)';
      antiSpamBox.style.color = '#fbbf24';
      antiSpamBox.innerHTML = `<i class="ph ph-shield-check" style="font-size: 17px; animation: pulse 1s infinite;"></i> <span>تأخیر امنیتی: ${antiSpamSec} ثانیه تا ارسال بعدی...</span>`;
    } else if (isFinished) {
      antiSpamBox.style.background = 'rgba(74, 222, 128, 0.15)';
      antiSpamBox.style.borderColor = 'rgba(74, 222, 128, 0.35)';
      antiSpamBox.style.color = '#4ade80';
      antiSpamBox.innerHTML = `<i class="ph ph-check-circle" style="font-size: 17px;"></i> <span>کمپین با موفقیت به پایان رسید</span>`;
    } else if (isStopped) {
      antiSpamBox.style.background = 'rgba(255, 77, 79, 0.15)';
      antiSpamBox.style.borderColor = 'rgba(255, 77, 79, 0.35)';
      antiSpamBox.style.color = '#ff4d4f';
      antiSpamBox.innerHTML = `<i class="ph ph-stop-circle" style="font-size: 17px;"></i> <span>عملیات توسط کاربر متوقف شد</span>`;
    } else {
      antiSpamBox.style.background = 'rgba(0, 240, 255, 0.12)';
      antiSpamBox.style.borderColor = 'rgba(0, 240, 255, 0.3)';
      antiSpamBox.style.color = 'var(--accent)';
      antiSpamBox.innerHTML = `<i class="ph ph-shield-check" style="font-size: 17px;"></i> <span>سیستم ضداسپم: فعال و آماده</span>`;
    }
  }

  // 4. Progress bar & status
  const stepText = document.getElementById('sender-gui-progress-step');
  const percentEl = document.getElementById('sender-gui-progress-percent');
  const progressBar = document.getElementById('sender-gui-progress-bar');

  const processed = successCount + failCount;
  const grandTotal = totalCount || (processed > 0 ? processed : 1);
  let percent = totalCount ? Math.min(100, Math.round((processed / totalCount) * 100)) : 0;

  if (isFinished) {
    percent = 100;
    if (stepText) stepText.innerText = `عملیات ارسال پایان یافت. (${successCount} موفق، ${failCount} ناموفق)`;
    if (statusBadge) {
      statusBadge.innerText = 'پایان یافت';
      statusBadge.style.color = '#4ade80';
    }
  } else if (isStopped) {
    if (stepText) stepText.innerText = 'عملیات ارسال توسط کاربر متوقف شد.';
    if (statusBadge) {
      statusBadge.innerText = 'متوقف شد';
      statusBadge.style.color = '#ff4d4f';
    }
  } else if (isFailed) {
    if (stepText) stepText.innerText = 'توقف عملیات ارسال به دلیل بروز خطا.';
    if (statusBadge) {
      statusBadge.innerText = 'خطا در ارسال';
      statusBadge.style.color = '#ff4d4f';
    }
  } else {
    if (stepText) stepText.innerText = `در حال ارسال پیام‌ها (${processed} از ${grandTotal} پردازش شد)...`;
    if (statusBadge) {
      statusBadge.innerText = 'در حال ارسال...';
      statusBadge.style.color = 'var(--accent)';
    }
  }

  if (percentEl) percentEl.innerText = `${percent}%`;
  if (progressBar) progressBar.style.width = `${percent}%`;

  // 5. Update KPI stats
  const statTotal = document.getElementById('sender-gui-stat-total-display');
  const statSuccess = document.getElementById('sender-gui-stat-success-display');
  const statFail = document.getElementById('sender-gui-stat-fail-display');
  const statFiltered = document.getElementById('sender-gui-stat-filtered-display');

  if (statTotal) statTotal.innerText = (totalCount !== null ? totalCount : processed).toLocaleString('fa-IR');
  if (statSuccess) statSuccess.innerText = successCount.toLocaleString('fa-IR');
  if (statFail) statFail.innerText = failCount.toLocaleString('fa-IR');
  if (statFiltered) statFiltered.innerText = filteredCount.toLocaleString('fa-IR');

  // Also sync existing hidden IDs for any legacy references
  const oldTot = document.getElementById('sender-stat-total');
  const oldSuc = document.getElementById('sender-stat-success');
  const oldFail = document.getElementById('sender-stat-fail');
  if (oldTot && totalCount !== null) oldTot.innerText = totalCount;
  if (oldSuc) oldSuc.innerText = successCount;
  if (oldFail) oldFail.innerText = failCount;

  // 6. Update Recipient Stream with signature check to eliminate reload flicker
  const recipientList = document.getElementById('sender-gui-recipient-list');
  const deliveryCountEl = document.getElementById('sender-gui-delivery-count');

  if (recipientList) {
    if (recipientsFeed.length === 0) {
      if (filteredCount > 0) {
        const filterSig = `filtered:${filteredCount}`;
        if (recipientList.dataset.feedSig !== filterSig) {
          recipientList.dataset.feedSig = filterSig;
          recipientList.innerHTML = `
            <div class="gui-feed-item purple">
              <div style="display: flex; align-items: center; gap: 10px;">
                <i class="ph ph-funnel" style="font-size: 16px; color: #c084fc;"></i>
                <div>
                  <div style="font-weight: bold; color: white; font-size: 13px;">پالایش و پاکسازی لیست</div>
                  <div style="color: var(--text-muted); font-size: 11px; margin-top: 2px;">تعداد ${filteredCount} شماره نامعتبر یا پنهان با موفقیت رد شدند.</div>
                </div>
              </div>
            </div>
          `;
        }
      } else {
        if (recipientList.dataset.feedSig !== 'empty') {
          recipientList.dataset.feedSig = 'empty';
          recipientList.innerHTML = `<div style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px 0;">در حال آماده‌سازی و ارسال اولین پیام...</div>`;
        }
      }
    } else {
      const recent = recipientsFeed.slice(-15).reverse();
      const sig = recent.map(r => `${r.phone}:${r.status}:${r.text}`).join('|');
      if (recipientList.dataset.feedSig !== sig) {
        recipientList.dataset.feedSig = sig;
        recipientList.innerHTML = recent.map((item) => {
          const isOk = item.status === 'success';
          const phoneFormatted = item.phone.length === 11 ? item.phone.replace(/(\d{4})(\d{3})(\d{4})/, '$1 $2 $3') : item.phone;
          return `
            <div class="gui-feed-item ${isOk ? 'success' : 'danger'}">
              <div style="display: flex; align-items: center; gap: 10px;">
                <i class="${isOk ? 'ph ph-check-circle' : 'ph ph-x-circle'}" style="font-size: 18px; color: ${isOk ? '#4ade80' : '#ff4d4f'};"></i>
                <div>
                  <div style="font-weight: bold; color: white; font-size: 14px; font-family: monospace;" dir="ltr">${phoneFormatted}</div>
                  <div style="color: ${isOk ? '#4ade80' : '#ff4d4f'}; font-size: 11px; margin-top: 2px;">${item.text}</div>
                </div>
              </div>
              <span style="font-size: 11px; color: ${isOk ? '#4ade80' : '#ff4d4f'}; background: ${isOk ? 'rgba(74, 222, 128, 0.12)' : 'rgba(255, 77, 79, 0.12)'}; padding: 3px 9px; border-radius: 12px; font-weight: bold;">
                ${isOk ? 'موفق' : 'خطا'}
              </span>
            </div>
          `;
        }).join('');
      }
    }

    if (deliveryCountEl) {
      deliveryCountEl.innerText = `${processed} مورد پردازش شد`;
    }
  }
}

function clearSenderLogsAndGUI() {
  lastSenderLogsText = '';
  lastSenderTaskId = null;

  // 1. Reset terminal console logs
  const logsBox = document.getElementById('sender-logs');
  if (logsBox) {
    logsBox.innerHTML = '<span style="color: var(--accent);">> سیستم ارسال پیام آماده است...</span>\n';
  }

  // 2. Reset GUI containers (show empty state)
  const emptyEl = document.getElementById('sender-gui-empty');
  const contentEl = document.getElementById('sender-gui-content');
  if (emptyEl) emptyEl.style.display = 'flex';
  if (contentEl) contentEl.style.display = 'none';

  // 3. Reset status badge
  const badge = document.getElementById('sender-status-badge');
  if (badge) {
    badge.innerText = 'آماده کار';
    badge.style.color = 'var(--text-muted)';
  }

  // 4. Reset progress & metrics
  const stepText = document.getElementById('sender-gui-progress-step');
  const percentEl = document.getElementById('sender-gui-progress-percent');
  const progressBar = document.getElementById('sender-gui-progress-bar');
  if (stepText) stepText.innerText = 'در انتظار شروع ارسال...';
  if (percentEl) percentEl.innerText = '0%';
  if (progressBar) progressBar.style.width = '0%';

  const statTotal = document.getElementById('sender-gui-stat-total-display');
  const statSuccess = document.getElementById('sender-gui-stat-success-display');
  const statFail = document.getElementById('sender-gui-stat-fail-display');
  const statFiltered = document.getElementById('sender-gui-stat-filtered-display');
  if (statTotal) statTotal.innerText = '0';
  if (statSuccess) statSuccess.innerText = '0';
  if (statFail) statFail.innerText = '0';
  if (statFiltered) statFiltered.innerText = '0';

  const oldTot = document.getElementById('sender-stat-total');
  const oldSuc = document.getElementById('sender-stat-success');
  const oldFail = document.getElementById('sender-stat-fail');
  if (oldTot) oldTot.innerText = '0';
  if (oldSuc) oldSuc.innerText = '0';
  if (oldFail) oldFail.innerText = '0';

  // 5. Reset recipient stream
  const recipientList = document.getElementById('sender-gui-recipient-list');
  if (recipientList) {
    recipientList.dataset.feedSig = '';
    recipientList.innerHTML = `<div style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px 0;">در حال آماده‌سازی و ارسال اولین پیام...</div>`;
  }
  const deliveryCountEl = document.getElementById('sender-gui-delivery-count');
  if (deliveryCountEl) deliveryCountEl.innerText = '0 مورد پردازش شد';

  // 6. Reset Anti-Spam box
  const antiSpamBox = document.getElementById('sender-gui-antispam-box');
  if (antiSpamBox) {
    antiSpamBox.style.background = 'rgba(0, 240, 255, 0.12)';
    antiSpamBox.style.borderColor = 'rgba(0, 240, 255, 0.3)';
    antiSpamBox.style.color = 'var(--accent)';
    antiSpamBox.innerHTML = `<i class="ph ph-shield-check" style="font-size: 17px;"></i> <span>سیستم ضداسپم: فعال و آماده</span>`;
  }

  // 7. Remove any sender tasks from memory and sidebar
  for (let tId in activeTasks) {
    if (activeTasks[tId].type === 'sender') {
      const itemEl = document.getElementById(`item-${tId}`);
      if (itemEl) itemEl.remove();
      delete activeTasks[tId];
    }
  }
  updateTasksSpinner();

  // 8. Tell backend to mark sender tasks as cleared
  fetch('api/stop_task.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ type: 'sender', clear: true })
  }).catch(e => console.error("Error clearing backend sender tasks:", e));

  // 9. Hide stop and clear buttons
  const stopBtn = document.getElementById('btn-stop-sending');
  const headerStopBtn = document.getElementById('btn-header-stop-sender');
  const clearBtn = document.getElementById('btn-clear-sender');
  const headerClearBtn = document.getElementById('btn-header-clear-sender');
  const startBtn = document.getElementById('btn-start-sending');
  if (stopBtn) stopBtn.style.display = 'none';
  if (headerStopBtn) headerStopBtn.style.display = 'none';
  if (clearBtn) clearBtn.style.display = 'none';
  if (headerClearBtn) headerClearBtn.style.display = 'none';
  if (startBtn) {
    startBtn.disabled = false;
    startBtn.style.display = 'flex';
  }

  showToast("پاکسازی", "کنسول لاگ و مانیتورینگ ارسال با موفقیت پاکسازی شدند.", "info");
}

function clearCrawlerLogsAndGUI() {
  lastCrawlerLogsText = '';
  lastCrawlerTaskId = null;
  if (typeof currentSelectedTask !== 'undefined') currentSelectedTask = null;

  const logsBox = document.getElementById('crawler-logs');
  if (logsBox) {
    logsBox.innerHTML = '<span style="color: var(--accent);">> سامانه کاوش آماده به کار است.</span>\n';
  }

  const emptyEl = document.getElementById('crawler-gui-empty');
  const contentEl = document.getElementById('crawler-gui-content');
  const livePill = document.getElementById('crawler-live-status-pill');
  const nameEl = document.getElementById('current-task-name');
  const clearBtn = document.getElementById('btn-header-clear-crawler');

  if (emptyEl) emptyEl.style.display = 'flex';
  if (contentEl) contentEl.style.display = 'none';
  if (livePill) livePill.style.display = 'none';
  if (nameEl) nameEl.innerText = 'هیچکدام';
  if (clearBtn) clearBtn.style.display = 'none';

  const feedList = document.getElementById('crawler-gui-feed-list');
  if (feedList) {
    feedList.dataset.feedSig = '';
    feedList.innerHTML = `<div style="color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px 0;">در حال انتظار برای ثبت رویدادها...</div>`;
  }

  showToast("پاکسازی", "کنسول و مانیتورینگ کاوش پاکسازی شدند.", "info");
}

// --- Notifications & Toasts ---
let notifCount = 0;
let notifs = [];

function toggleNotifMenu(fromPopState = false) {
  const menu = document.getElementById('notif-menu');
  const badge = document.getElementById('notif-badge');
  const btn = document.querySelector('#notif-dropdown-container .icon-btn');
  
  const isOpening = !menu.classList.contains('show');
  
  if (isOpening) {
    menu.classList.add('show');
    if(btn) btn.classList.add('active');
    
    let replacingState = false;
    const pMenu = document.getElementById('profile-menu');
    if(pMenu && pMenu.classList.contains('show')) {
      toggleProfileMenu(true);
      replacingState = true;
    }
    
    // Reset badge
    notifCount = 0;
    if(badge) {
      badge.style.display = 'none';
      badge.innerText = '0';
    }
    
    if (!fromPopState) {
        if (replacingState) {
            history.replaceState({ notifMenuOpen: true }, "");
        } else {
            history.pushState({ notifMenuOpen: true }, "");
        }
    }
  } else {
    menu.classList.remove('show');
    if(btn) btn.classList.remove('active');
    
    if (!fromPopState && history.state && history.state.notifMenuOpen) {
        history.back();
    }
  }
}

function showToast(title, message, type='success') {
  const container = document.getElementById('toast-container');
  if(!container) return;
  
  const toast = document.createElement('div');
  const icon = type === 'success' ? '<i class="ph ph-check-circle" style="color: #4ade80; font-size: 24px;"></i>' : '<i class="ph ph-warning-circle" style="color: #ff4d4f; font-size: 24px;"></i>';
  const borderColor = type === 'success' ? 'rgba(74, 222, 128, 0.4)' : 'rgba(255, 77, 79, 0.4)';
  const shadowColor = type === 'success' ? 'rgba(74, 222, 128, 0.15)' : 'rgba(255, 77, 79, 0.15)';
  
  toast.style.cssText = `
    background: rgba(18, 23, 33, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid ${borderColor};
    border-radius: 12px;
    padding: 15px 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 10px 25px ${shadowColor};
    transform: translateX(120%);
    transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    pointer-events: auto;
    width: 320px;
  `;
  
  toast.innerHTML = `
    ${icon}
    <div style="flex: 1;">
      <div style="color: white; font-weight: bold; font-size: 14px; margin-bottom: 3px;">${title}</div>
      <div style="color: var(--text-muted); font-size: 12px; line-height: 1.4;">${message}</div>
    </div>
  `;
  
  container.appendChild(toast);
  
  // Animate in
  setTimeout(() => { toast.style.transform = 'translateX(0)'; }, 50);
  
  // Animate out and remove
  setTimeout(() => {
    toast.style.transform = 'translateX(120%)';
    setTimeout(() => toast.remove(), 400);
  }, 4000);
}

function addNotification(title, message, type='success') {
  const notifId = 'notif_' + Date.now();
  const list = document.getElementById('notif-list');
  const empty = document.getElementById('empty-notif');
  const badge = document.getElementById('notif-badge');
  
  if(empty) empty.style.display = 'none';
  
  const icon = type === 'success' ? '<i class="ph ph-check-circle" style="color: #4ade80; font-size: 20px;"></i>' : '<i class="ph ph-warning-circle" style="color: #ff4d4f; font-size: 20px;"></i>';
  
  const item = document.createElement('div');
  item.id = notifId;
  item.style.cssText = 'background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 10px; display: flex; gap: 12px; position: relative; animation: alertPop 0.3s;';
  
  const timeStr = new Date().toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
  
  item.innerHTML = `
    <div style="padding-top: 2px;">${icon}</div>
    <div style="flex: 1; padding-left: 20px;">
      <div style="color: white; font-size: 13px; font-weight: bold; margin-bottom: 4px;">${title}</div>
      <div style="color: var(--text-muted); font-size: 11px; line-height: 1.5;">${message}</div>
      <div style="color: rgba(255,255,255,0.2); font-size: 10px; margin-top: 5px; text-align: left;">${timeStr}</div>
    </div>
    <div style="position: absolute; left: 8px; top: 8px; color: rgba(255,255,255,0.2); cursor: pointer; padding: 2px;" onclick="removeNotif('${notifId}')" onmouseover="this.style.color='#ff4d4f'" onmouseout="this.style.color='rgba(255,255,255,0.2)'">
      <i class="ph ph-x"></i>
    </div>
  `;
  
  list.insertBefore(item, list.firstChild);
  
  // Update badge if menu is closed
  const menu = document.getElementById('notif-menu');
  if(menu && !menu.classList.contains('show')) {
    notifCount++;
    if(badge) {
      badge.style.display = 'flex';
      badge.innerText = notifCount > 9 ? '+9' : notifCount;
    }
  }
}

function removeNotif(id) {
  const el = document.getElementById(id);
  if(el) {
    el.style.opacity = '0';
    el.style.transform = 'scale(0.9)';
    el.style.transition = '0.2s';
    setTimeout(() => {
      el.remove();
      const list = document.getElementById('notif-list');
      if(list.children.length === 1 && list.children[0].id === 'empty-notif') {
        document.getElementById('empty-notif').style.display = 'block';
      }
    }, 200);
  }
}

function clearAllNotifs() {
  const list = document.getElementById('notif-list');
  Array.from(list.children).forEach(child => {
    if(child.id !== 'empty-notif') child.remove();
  });
  const empty = document.getElementById('empty-notif');
  if(empty) empty.style.display = 'block';
}

// Close notif menu if clicked outside
document.addEventListener('click', function(event) {
  const notifContainer = document.getElementById('notif-dropdown-container');
  const notifMenu = document.getElementById('notif-menu');
  if (notifMenu && notifMenu.classList.contains('show') && notifContainer && !notifContainer.contains(event.target)) {
    toggleNotifMenu();
  }
});


function showCrawlerForm() {
  const platform = document.getElementById('crawler-platform').value;
  const divarForm = document.getElementById('divar-form');
  const sheypoorForm = document.getElementById('sheypoor-form');
  if (divarForm) divarForm.style.display = platform === 'divar' ? 'block' : 'none';
  if (sheypoorForm) sheypoorForm.style.display = platform === 'sheypoor' ? 'block' : 'none';
}

async function startSheypoorCrawler() {
  const keyword = document.getElementById('sheypoor-keyword').value;
  const max_pages = Math.max(1, parseInt(document.getElementById('sheypoor-pages').value) || 1);
  const citySelect = document.getElementById('sheypoor-city');
  const city_id = parseInt(citySelect.value);
  const city_name = citySelect.options[citySelect.selectedIndex].text;
  if(!keyword) {
    alert("لطفاً کلمه کلیدی را وارد کنید.");
    return;
  }
  
  // Switch to running crawls tab
  const runningTabBtn = document.getElementById('nav-running-crawls');
  switchCrawlerTab('running-crawls', runningTabBtn);
  
  // Generate task ID
  const taskId = 'task_' + Date.now();
  const taskName = `کاوش شیپور: ${keyword} در ${city_name}`;
  
  activeTasks[taskId] = {
    name: taskName,
    logs: [`<div style="color: #4ade80;">> [System] Starting Sheypoor crawler for keyword: "${keyword}"...</div>`],
    status: 'running',
    type: 'crawler'
  };
  showToast("شروع پردازش", `تسک "${taskName}" با موفقیت استارت خورد.`, 'success');
  addNotification("شروع عملیات کاوش", `تسک "${taskName}" در پس‌زمینه در حال اجرا است.`, 'success');
  
  updateTasksSpinner();
  // Remove "no tasks" message
  const noTasksMsg = document.getElementById('no-tasks-msg');
  if(noTasksMsg) noTasksMsg.style.display = 'none';
  
  // Add task to sidebar list
  const taskList = document.getElementById('active-tasks-list');
  const taskItem = document.createElement('div');
  taskItem.id = `item-${taskId}`;
  taskItem.className = 'task-list-item';
  taskItem.innerHTML = `
    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
      <div>
        <div style="font-size: 13px; font-weight: bold; color: white;">${taskName}</div>
        <div style="font-size: 11px; color: var(--accent); margin-top: 5px;" id="status-${taskId}">در حال اجرا...</div>
      </div>
      <div class="stop-task-btn" onclick="stopTask(event, '${taskId}')" style="color: #ff4d4f; font-size: 22px; cursor: pointer; padding: 2px; display: flex; align-items: center; justify-content: center;" title="توقف کاوش">
        <i class="ph ph-stop-circle"></i>
      </div>
    </div>
  `;
  taskItem.style.cssText = 'padding: 12px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; cursor: pointer; transition: 0.3s;';
  
  taskItem.onmouseenter = () => { if(currentSelectedTask !== taskId) taskItem.style.borderColor = 'var(--accent)'; };
  taskItem.onmouseleave = () => { if(currentSelectedTask !== taskId) taskItem.style.borderColor = 'rgba(255,255,255,0.1)'; };
  taskItem.onclick = () => selectTask(taskId);
  
  taskList.appendChild(taskItem);
  
  // Select this task immediately
  selectTask(taskId);
  
  // Start backend process
  try {
    const delayEl = document.getElementById('config-sheypoor-delay');
    const delayVal = delayEl ? parseFloat(delayEl.value) : null;
    const res = await fetch(`api/crawler.php?action=start`, { 
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            platform: 'sheypoor',
            keyword: keyword,
            max_pages: parseInt(max_pages),
            task_id: taskId,
            city_id: city_id,
            city_name: city_name,
            delay: !isNaN(delayVal) && delayVal > 0 ? delayVal : undefined
        })
    });
    const data = await res.json();
    appendLog(taskId, `<div>> [Python Core] ${data.message}</div>`);
    
    // Check real-time logs via centralized polling
    startPollingTask(taskId);
  } catch (e) {
    appendLog(taskId, `<div style="color: #ff4d4f;">> [Error] Failed to connect to Python crawler service.</div>`);
    activeTasks[taskId].status = 'error'; updateTasksSpinner();
    document.getElementById(`status-${taskId}`).innerText = 'خطا در اجرا';
    document.getElementById(`status-${taskId}`).style.color = '#ff4d4f';
  }
}

async function startDivarCrawler() {
  const keyword = document.getElementById('divar-keyword').value;
  const max_pages = Math.max(1, parseInt(document.getElementById('divar-pages').value) || 1);
  const citySelect = document.getElementById('divar-city');
  const city_id = parseInt(citySelect.value);
  const city_name = citySelect.options[citySelect.selectedIndex].text;
  if(!keyword) {
    alert("لطفاً کلمه کلیدی را وارد کنید.");
    return;
  }
  
  // Switch to running crawls tab
  const runningTabBtn = document.getElementById('nav-running-crawls');
  switchCrawlerTab('running-crawls', runningTabBtn);
  
  // Generate task ID
  const taskId = 'task_' + Date.now();
  const taskName = `کاوش دیوار: ${keyword} در ${city_name}`;
  
  activeTasks[taskId] = {
    name: taskName,
    logs: [`<div style="color: #4ade80;">> [System] Starting Divar crawler for keyword: "${keyword}"...</div>`],
    status: 'running',
    type: 'crawler'
  };
  showToast("شروع پردازش", `تسک "${taskName}" با موفقیت استارت خورد.`, 'success');
  addNotification("شروع عملیات کاوش", `تسک "${taskName}" در پس‌زمینه در حال اجرا است.`, 'success');
  
  updateTasksSpinner();
  // Remove "no tasks" message
  const noTasksMsg = document.getElementById('no-tasks-msg');
  if(noTasksMsg) noTasksMsg.style.display = 'none';
  
  // Add task to sidebar list
  const taskList = document.getElementById('active-tasks-list');
  const taskItem = document.createElement('div');
  taskItem.id = `item-${taskId}`;
  taskItem.className = 'task-list-item';
  taskItem.innerHTML = `
    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
      <div>
        <div style="font-size: 13px; font-weight: bold; color: white;">${taskName}</div>
        <div style="font-size: 11px; color: var(--accent); margin-top: 5px;" id="status-${taskId}">در حال اجرا...</div>
      </div>
      <div class="stop-task-btn" onclick="stopTask(event, '${taskId}')" style="color: #ff4d4f; font-size: 22px; cursor: pointer; padding: 2px; display: flex; align-items: center; justify-content: center;" title="توقف کاوش">
        <i class="ph ph-stop-circle"></i>
      </div>
    </div>
  `;
  taskItem.style.cssText = 'padding: 12px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; cursor: pointer; transition: 0.3s;';
  
  taskItem.onmouseenter = () => { if(currentSelectedTask !== taskId) taskItem.style.borderColor = 'var(--accent)'; };
  taskItem.onmouseleave = () => { if(currentSelectedTask !== taskId) taskItem.style.borderColor = 'rgba(255,255,255,0.1)'; };
  taskItem.onclick = () => selectTask(taskId);
  
  taskList.appendChild(taskItem);
  
  // Select this task immediately
  selectTask(taskId);
  
  // Simulate backend process
  try {
    const delayEl = document.getElementById('config-divar-delay');
    const delayVal = delayEl ? parseFloat(delayEl.value) : null;
    const res = await fetch(`api/crawler.php?action=start`, { 
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            platform: 'divar',
            keyword: keyword,
            max_pages: parseInt(max_pages),
            task_id: taskId,
            city_id: city_id,
            city_name: city_name,
            delay: !isNaN(delayVal) && delayVal > 0 ? delayVal : undefined
        })
    });
    const data = await res.json();
    appendLog(taskId, `<div>> [Python Core] ${data.message}</div>`);
    
    
    
    // Check real-time logs via the centralized polling
    startPollingTask(taskId);
    
    
  } catch (e) {
    appendLog(taskId, `<div style="color: #ff4d4f;">> [Error] Failed to connect to Python crawler service.</div>`);
    activeTasks[taskId].status = 'error'; updateTasksSpinner();
    document.getElementById(`status-${taskId}`).innerText = 'خطا در اجرا';
    document.getElementById(`status-${taskId}`).style.color = '#ff4d4f';
  }
}

function selectTask(taskId) {
  currentSelectedTask = taskId;
  
  // Update styles in list
  document.querySelectorAll('.task-list-item').forEach(el => {
    el.style.background = 'rgba(0,0,0,0.3)';
    el.style.borderColor = 'rgba(255,255,255,0.1)';
  });
  const activeItem = document.getElementById(`item-${taskId}`);
  if (activeItem) {
    activeItem.style.background = 'rgba(0, 240, 255, 0.1)';
    activeItem.style.borderColor = 'var(--accent)';
  }
  
  // Render logs
  const isSender = activeTasks[taskId] && activeTasks[taskId].type === 'sender';
  if (!isSender) {
    const nameEl = document.getElementById('current-task-name');
    if(nameEl) nameEl.innerText = activeTasks[taskId] ? activeTasks[taskId].name : 'هیچکدام';
  }
  const logsBox = document.getElementById(isSender ? 'sender-logs' : 'crawler-logs');
  if (logsBox && activeTasks[taskId]) {
    logsBox.innerHTML = activeTasks[taskId].logs.join('');
    logsBox.scrollTop = logsBox.scrollHeight;
  }
  
  // Update GUI Monitor
  if (isSender) {
    updateSenderGUI(taskId, activeTasks[taskId] ? (activeTasks[taskId].rawLogs || activeTasks[taskId].logs.join('\n')) : '');
  } else {
    updateCrawlerGUI(taskId, activeTasks[taskId] ? (activeTasks[taskId].rawLogs || activeTasks[taskId].logs.join('\n')) : '');
  }
}

function appendLog(taskId, logHtml) {
  if (activeTasks[taskId]) {
    activeTasks[taskId].logs.push(logHtml);
    // If it's the currently selected task, update the DOM immediately
    if (currentSelectedTask === taskId) {
      const isSender = activeTasks[taskId].type === 'sender';
      const logsBox = document.getElementById(isSender ? 'sender-logs' : 'crawler-logs');
      if (logsBox) {
        logsBox.innerHTML += logHtml;
        logsBox.scrollTop = logsBox.scrollHeight;
      }
      if (isSender) {
        updateSenderGUI(taskId, activeTasks[taskId].rawLogs || activeTasks[taskId].logs.join('\n'));
      } else {
        updateCrawlerGUI(taskId, activeTasks[taskId].rawLogs || activeTasks[taskId].logs.join('\n'));
      }
    }
  }
}


function stopTask(event, taskId) {
  event.stopPropagation(); // Prevent triggering the row click
  if (activeTasks[taskId] && activeTasks[taskId].status === 'running') {
    activeTasks[taskId].status = 'stopped';
    const taskType = activeTasks[taskId].type;

    // Tell the backend to mark it as stopped in the logs
    fetch('api/stop_task.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ task_id: taskId, type: taskType })
    }).catch(err => console.error('Failed to stop task in backend', err));

    const statusEl = document.getElementById(`status-${taskId}`);
    if(statusEl) {
      statusEl.innerText = 'متوقف شد';
      statusEl.style.color = '#ff4d4f';
    }
    
    // Hide the stop button itself
    const btn = event.currentTarget;
    if (btn) btn.style.display = 'none';
    
    appendLog(taskId, `<div style="color: #ff4d4f; font-weight: bold;">> [System] عملیات توسط کاربر متوقف شد.</div>`);
    showToast("توقف عملیات", `تسک "${activeTasks[taskId].name}" با موفقیت متوقف شد.`, 'error');
    addNotification("توقف دستی عملیات", `تسک "${activeTasks[taskId].name}" به درخواست شما استپ شد.`, 'error');
    
    // Add shrinking progress bar
    const itemEl = document.getElementById(`item-${taskId}`);
    if (itemEl) {
      itemEl.style.position = 'relative';
      itemEl.style.overflow = 'hidden';
      
      const progressBar = document.createElement('div');
      progressBar.style.position = 'absolute';
      progressBar.style.bottom = '0';
      progressBar.style.left = '0';
      progressBar.style.height = '3px';
      progressBar.style.background = '#ff4d4f';
      progressBar.style.width = '100%';
      progressBar.style.transition = 'width 5s linear';
      
      itemEl.appendChild(progressBar);
      
      // Trigger animation
      setTimeout(() => {
        progressBar.style.width = '0%';
      }, 50);
      
      // Remove after 5 seconds
      setTimeout(() => {
        const taskType = activeTasks[taskId].type;
        
        if (currentSelectedTask === taskId) {
            currentSelectedTask = null;
            if (taskType === 'sender') {
                const logsBox = document.getElementById('sender-logs');
                if (logsBox) logsBox.innerHTML = '<div style="color: var(--text-muted);">&gt; سیستم ارسال پیام آماده است...</div>';
                updateSenderGUI(null, '');
            } else {
                const logsBox = document.getElementById('crawler-logs');
                if (logsBox) logsBox.innerHTML = '<div style="color: var(--text-muted);">برای مشاهده لاگ‌ها، یک تسک را از لیست انتخاب کنید.</div>';
                const nameEl = document.getElementById('current-task-name');
                if (nameEl) nameEl.innerText = 'هیچکدام';
                updateCrawlerGUI(null, '');
            }
        }

        if (itemEl && itemEl.parentNode) itemEl.remove();
        delete activeTasks[taskId];
        updateTasksSpinner();
        
        if (taskType === 'sender') {
            const badge = document.getElementById('sender-status-badge');
            if(badge) {
                badge.innerText = 'متوقف شد';
                badge.style.color = '#ff4d4f';
            }
        } else {
            loadCompletedCrawls();
        }
      }, 5050);
    }
  }
}




// --- Settings & Sessions Management ---
async function checkDivarSessionUI() {
  const btn = document.querySelector('#divar-session-action button.glow-btn');
  const badge = document.getElementById('badge-divar');
  const form = document.getElementById('divar-session-form');
  const actionDiv = document.getElementById('divar-session-action');
  
  if (btn) btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; margin-left: 5px;"></i> در حال بررسی...';
  
  try {
    const res = await fetch('api/settings.php?action=get_divar_token');
    const data = await res.json();
    
    if (data.status === 'success') {
      badge.innerHTML = '<span style="color: #4ade80; font-weight: bold; display: inline-flex; align-items: center; gap: 5px;"><i class="ph ph-check-circle"></i> متصل و فعال <i class="ph ph-x" style="color: #ff4d4f; cursor: pointer; margin-right: 10px; font-size: 14px; background: rgba(255,77,79,0.1); border-radius: 50%; padding: 2px;" onclick="deleteDivarSession()" title="حذف نشست"></i></span>';
      if (btn) btn.innerHTML = 'بررسی مجدد وضعیت';
      
      form.style.display = 'none';
      if (actionDiv) actionDiv.style.display = 'block';
      
      // Update card border to green
      document.getElementById('card-divar').style.borderColor = 'rgba(74, 222, 128, 0.4)';
      document.getElementById('card-divar').style.boxShadow = '0 0 20px rgba(74, 222, 128, 0.1)';
      
    } else {
      badge.innerHTML = '<span style="color: #ff4d4f; font-weight: bold;"><i class="ph ph-warning-circle"></i> یافت نشد / منقضی</span>';
      if (btn) btn.innerHTML = 'بررسی وضعیت نشست دیوار';
      
      // Hide action button, show form
      if (actionDiv) actionDiv.style.display = 'none';
      form.style.display = 'block';
      
      // Update card border to red
      document.getElementById('card-divar').style.borderColor = 'rgba(255, 77, 79, 0.4)';
      document.getElementById('card-divar').style.boxShadow = 'none';
    }
  } catch(e) {
    alert("خطا در ارتباط با سرور");
    if (btn) btn.innerHTML = 'بررسی وضعیت نشست دیوار';
  }
}

async function saveDivarTokenUI() {
  const token = document.getElementById('input-divar-token').value;
  if (!token || token.length < 20) {
    alert("لطفاً یک توکن معتبر وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#divar-manual-login button');
  if (btn) btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; margin-left: 5px;"></i> در حال ذخیره...';
  
  try {
    const res = await fetch('api/settings.php?action=save_divar_token', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token: token })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      alert("توکن با موفقیت در هسته سرور ذخیره شد!");
      document.getElementById('divar-session-form').style.display = 'none';
      document.getElementById('divar-session-action').style.display = 'block';
      checkDivarSessionUI();
      checkDashboardSession();
    } else {
      alert("خطا در ذخیره توکن: " + data.message);
      if (btn) btn.innerHTML = 'ثبت توکن دستی';
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    if (btn) btn.innerHTML = 'ثبت توکن دستی';
  }
}

let sheypoorVerifyToken = '';

async function checkSheypoorSessionUI() {
  const btn = document.querySelector('#sheypoor-session-action button.glow-btn');
  const badge = document.getElementById('badge-sheypoor');
  const form = document.getElementById('sheypoor-session-form');
  const actionDiv = document.getElementById('sheypoor-session-action');
  
  if (btn) btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; margin-left: 5px;"></i> در حال بررسی...';
  
  try {
    const res = await fetch('api/settings.php?action=get_sheypoor_token');
    const data = await res.json();
    
    if (data.status === 'success') {
      const phoneStr = data.phone ? ` (${data.phone})` : '';
      badge.innerHTML = `<span style="color: #4ade80; font-weight: bold; display: inline-flex; align-items: center; gap: 5px;"><i class="ph ph-check-circle"></i> متصل و فعال${phoneStr} <i class="ph ph-x" style="color: #ff4d4f; cursor: pointer; margin-right: 10px; font-size: 14px; background: rgba(255,77,79,0.1); border-radius: 50%; padding: 2px;" onclick="deleteSheypoorSession()" title="حذف نشست"></i></span>`;
      if (btn) btn.innerHTML = 'بررسی مجدد وضعیت';
      if (form) form.style.display = 'none';
      if (actionDiv) actionDiv.style.display = 'block';
      
      const card = document.getElementById('card-sheypoor');
      if (card) {
        card.style.borderColor = 'rgba(74, 222, 128, 0.4)';
        card.style.boxShadow = '0 0 20px rgba(74, 222, 128, 0.1)';
      }
    } else if (data.status === 'expired') {
      const phoneStr = data.phone ? ` (${data.phone})` : '';
      badge.innerHTML = `<span style="color: #f59e0b; font-weight: bold; display: inline-flex; align-items: center; gap: 5px;"><i class="ph ph-warning-circle"></i> منقضی شده${phoneStr} <i class="ph ph-x" style="color: #ff4d4f; cursor: pointer; margin-right: 10px; font-size: 14px; background: rgba(255,77,79,0.1); border-radius: 50%; padding: 2px;" onclick="deleteSheypoorSession()" title="حذف نشست"></i></span>`;
      if (btn) btn.innerHTML = 'بررسی وضعیت نشست شیپور';
      if (actionDiv) actionDiv.style.display = 'none';
      if (form) form.style.display = 'block';
      
      const card = document.getElementById('card-sheypoor');
      if (card) {
        card.style.borderColor = 'rgba(245, 158, 11, 0.4)';
        card.style.boxShadow = '0 0 20px rgba(245, 158, 11, 0.1)';
      }
    } else {
      badge.innerHTML = '<span style="color: #ff4d4f; font-weight: bold;"><i class="ph ph-warning-circle"></i> یافت نشد / نامتصل</span>';
      if (btn) btn.innerHTML = 'بررسی وضعیت نشست شیپور';
      if (actionDiv) actionDiv.style.display = 'none';
      if (form) form.style.display = 'block';
      
      const card = document.getElementById('card-sheypoor');
      if (card) {
        card.style.borderColor = 'rgba(255, 77, 79, 0.4)';
        card.style.boxShadow = 'none';
      }
    }
  } catch(e) {
    alert("خطا در ارتباط با سرور");
    if (btn) btn.innerHTML = 'بررسی وضعیت نشست شیپور';
  }
}

async function saveSheypoorTokenUI() {
  const token = document.getElementById('input-sheypoor-token').value;
  if (!token || token.length < 15) {
    alert("لطفاً یک توکن معتبر شیپور وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#sheypoor-manual-login button');
  if (btn) btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; margin-left: 5px;"></i> در حال ذخیره...';
  
  try {
    const res = await fetch('api/settings.php?action=save_sheypoor_token', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token: token })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      alert("توکن شیپور با موفقیت در هسته سرور ذخیره شد!");
      document.getElementById('sheypoor-session-form').style.display = 'none';
      document.getElementById('sheypoor-session-action').style.display = 'block';
      checkSheypoorSessionUI();
      checkDashboardSession();
    } else {
      alert("خطا در ذخیره توکن: " + data.message);
      if (btn) btn.innerHTML = 'ثبت توکن دستی شیپور';
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    if (btn) btn.innerHTML = 'ثبت توکن دستی شیپور';
  }
}

async function requestSheypoorCode() {
  const phone = document.getElementById('input-sheypoor-phone').value;
  if (!phone || phone.length < 10) {
    alert("لطفاً یک شماره موبایل معتبر وارد کنید (مثال: 09123456789).");
    return;
  }
  
  const btn = document.querySelector('#sheypoor-phone-step button');
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال ارسال...';
  btn.disabled = true;
  
  try {
    const res = await fetch('api/settings.php?action=request_sheypoor_code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ phone: phone })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      sheypoorVerifyToken = data.verify_token || '';
      document.getElementById('sheypoor-phone-step').style.display = 'none';
      document.getElementById('sheypoor-code-step').style.display = 'block';
      const codeInput = document.getElementById('input-sheypoor-code');
      if (codeInput) {
        codeInput.value = '';
        codeInput.focus();
      }
    } else {
      alert(data.message || "خطا در ارسال کد تایید از سمت شیپور");
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
  } finally {
    btn.innerHTML = originalText;
    btn.disabled = false;
  }
}

async function verifySheypoorCode() {
  const phone = document.getElementById('input-sheypoor-phone').value;
  const code = document.getElementById('input-sheypoor-code').value;
  
  if (!code || code.length < 4) {
    alert("لطفاً کد تایید ۴ رقمی پیامک شده را وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#sheypoor-code-step button.glow-btn');
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال تایید...';
  btn.disabled = true;
  
  try {
    const res = await fetch('api/settings.php?action=verify_sheypoor_code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ phone: phone, code: code, verify_token: sheypoorVerifyToken })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      alert("احراز هویت شیپور با موفقیت انجام شد و نشست متصل گردید!");
      document.getElementById('sheypoor-session-form').style.display = 'none';
      document.getElementById('sheypoor-session-action').style.display = 'block';
      resetSheypoorAuth();
      checkSheypoorSessionUI();
      checkDashboardSession();
    } else {
      alert(data.message || "کد تایید اشتباه است یا منقضی شده");
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
  } finally {
    btn.innerHTML = originalText;
    btn.disabled = false;
  }
}

function resetSheypoorAuth() {
  document.getElementById('sheypoor-code-step').style.display = 'none';
  document.getElementById('sheypoor-phone-step').style.display = 'block';
  document.getElementById('input-sheypoor-code').value = '';
  sheypoorVerifyToken = '';
  const btn = document.querySelector('#sheypoor-phone-step button');
  if (btn) btn.innerHTML = 'ارسال کد تایید پیامکی';
}

async function requestDivarCode() {
  const phone = document.getElementById('input-divar-phone').value;
  if (!phone || phone.length < 10) {
    alert("لطفاً یک شماره موبایل معتبر وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#divar-phone-step button');
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال ارسال...';
  
  try {
    const res = await fetch('api/settings.php?action=request_code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ phone: phone })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      document.getElementById('divar-phone-step').style.display = 'none';
      document.getElementById('divar-code-step').style.display = 'block';
    } else {
      alert(data.message);
      btn.innerHTML = originalText;
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    btn.innerHTML = originalText;
  }
}

async function verifyDivarCode() {
  const phone = document.getElementById('input-divar-phone').value;
  const code = document.getElementById('input-divar-code').value;
  
  if (!code || code.length < 4) {
    alert("لطفاً کد تایید را وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#divar-code-step button.glow-btn');
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال تایید...';
  
  try {
    const res = await fetch('api/settings.php?action=verify_code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ phone: phone, code: code, transaction_hash: baleTransactionHash })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      alert("احراز هویت با موفقیت انجام شد و نشست متصل گردید!");
      document.getElementById('divar-session-form').style.display = 'none';
      document.getElementById('divar-session-action').style.display = 'block';
      checkDivarSessionUI();
    } else {
      alert(data.message);
      btn.innerHTML = originalText;
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    btn.innerHTML = originalText;
  }
}

function resetDivarAuth() {
  document.getElementById('divar-code-step').style.display = 'none';
  document.getElementById('divar-phone-step').style.display = 'block';
  document.getElementById('input-divar-code').value = '';
  document.querySelector('#divar-phone-step button').innerHTML = 'ارسال کد تایید پیامکی';
}

// Profile Menu Logic
function toggleProfileMenu(fromPopState = false) {
  const menu = document.getElementById('profile-menu');
  const btn = document.querySelector('#profile-dropdown-container .icon-btn');
  
  const isOpening = !menu.classList.contains('show');
  
  if (isOpening) {
      menu.classList.add('show');
      if(btn) btn.classList.add('active');
      
      let replacingState = false;
      const nMenu = document.getElementById('notif-menu');
      if(nMenu && nMenu.classList.contains('show')) {
        toggleNotifMenu(true);
        replacingState = true;
      }
      
      if (!fromPopState) {
          if (replacingState) {
              history.replaceState({ profileMenuOpen: true }, "");
          } else {
              history.pushState({ profileMenuOpen: true }, "");
          }
      }
  } else {
      menu.classList.remove('show');
      if(btn) btn.classList.remove('active');
      
      if (!fromPopState && history.state && history.state.profileMenuOpen) {
          history.back();
      }
  }
}

// Close menu when clicking outside
document.addEventListener('click', function(event) {
  const container = document.getElementById('profile-dropdown-container');
  const menu = document.getElementById('profile-menu');
  if (menu && menu.classList.contains('show') && container && !container.contains(event.target)) {
    toggleProfileMenu();
  }
});

// --- Password Change Logic ---
function openPasswordModal(fromPopState = false) {
  let replacingState = false;
  const menu = document.getElementById('profile-menu');
  if (menu && menu.classList.contains('show')) {
      toggleProfileMenu(true);
      replacingState = true;
  }
  
  document.getElementById('input-curr-pwd').value = '';
  document.getElementById('input-new-pwd').value = '';
  document.getElementById('password-modal').classList.add('show');
  
  if(!fromPopState) {
      if (replacingState) {
          history.replaceState({ passwordModalOpen: true }, "");
      } else {
          history.pushState({ passwordModalOpen: true }, "");
      }
  }
}

function closePasswordModal(fromPopState = false) {
  document.getElementById('password-modal').classList.remove('show');
  if(!fromPopState && history.state && history.state.passwordModalOpen) {
    history.back();
  }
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
function switchSettingsTab(tabName, fromPopState = false) {
  if (!fromPopState) {
    history.pushState({ action: 'switchSettingsTab', tabName: tabName }, "");
  }
  localStorage.setItem('activeSettingsTab', tabName);
  
  // Hide all tabs
  const tabSessions = document.getElementById('settings-tab-sessions');
  const tabCrawler = document.getElementById('settings-tab-crawler');
  const tabPlatforms = document.getElementById('settings-tab-platforms');
  const tabBackup = document.getElementById('settings-tab-backup');
  const tabProxy = document.getElementById('settings-tab-proxy');
  
  if(tabSessions) tabSessions.style.display = 'none';
  if(tabCrawler) tabCrawler.style.display = 'none';
  if(tabPlatforms) tabPlatforms.style.display = 'none';
  if(tabBackup) tabBackup.style.display = 'none';
  if(tabProxy) tabProxy.style.display = 'none';
  
  // Update inner nav
  const viewSettings = document.getElementById('view-settings');
  if(viewSettings) {
      viewSettings.querySelectorAll('.inner-nav-item').forEach(el => el.classList.remove('active'));
  }
  const navItem = document.getElementById('nav-settings-' + tabName);
  if(navItem) navItem.classList.add('active');
  
  // Show target tab
  const targetTab = document.getElementById('settings-tab-' + tabName);
  if(targetTab) targetTab.style.display = 'block';
  
  if (tabName === 'crawler') {
    loadCrawlerConfig('divar');
    loadCrawlerConfig('sheypoor');
  } else if (tabName === 'platforms') {
    loadCrawlerConfig('rubika');
    loadCrawlerConfig('bale');
    loadCrawlerConfig('whatsapp');
  } else if (tabName === 'backup') {
    initBackupDropzones();
  } else if (tabName === 'sessions') {
    checkDivarSessionUI();
    checkSheypoorSessionUI();
    checkBaleSessionUI();
    checkRubikaSessionUI();
    checkWhatsappSessionUI();
  } else if (tabName === 'proxy') {
    loadProxySettingsUI();
  }
}

async function loadCrawlerConfig(platform) {
  try {
    const res = await fetch(`api/crawler_config.php?action=get&platform=${platform}`);
    const data = await res.json();
    if (platform === 'divar') {
      const el = document.getElementById('config-divar-delay');
      if(el) el.value = data.REQUEST_DELAY_SECONDS !== undefined ? data.REQUEST_DELAY_SECONDS : 1.5;
    } else if (platform === 'sheypoor') {
      const el = document.getElementById('config-sheypoor-delay');
      if(el) el.value = data.REQUEST_DELAY_SECONDS !== undefined ? data.REQUEST_DELAY_SECONDS : 1.5;
    } else if (platform === 'bale') {
      const el = document.getElementById('config-bale-delay');
      if(el) el.value = data.DELAY_BETWEEN_MESSAGES !== undefined ? data.DELAY_BETWEEN_MESSAGES : 15;
    } else if (platform === 'rubika') {
      const el = document.getElementById('config-rubika-delay');
      if(el) el.value = data.DELAY_BETWEEN_MESSAGES !== undefined ? data.DELAY_BETWEEN_MESSAGES : 15;
    } else if (platform === 'whatsapp') {
      const el = document.getElementById('config-whatsapp-delay');
      if(el) el.value = data.DELAY_BETWEEN_MESSAGES !== undefined ? data.DELAY_BETWEEN_MESSAGES : 15;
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
        container.innerHTML = '<p style="color: var(--text-muted); font-size: 14px;">در حال حاضر هیچ کاوشی ثبت نشده است.</p>';
        const senderSelect = document.getElementById('sender-crawl-list');
        if (senderSelect) {
            senderSelect.innerHTML = '<option value="" disabled selected hidden>بانک اطلاعاتی خالی است</option>';
            const wrapper = senderSelect.nextElementSibling;
            if (wrapper && wrapper.classList.contains('custom-select-wrapper')) {
                wrapper.remove();
            }
            senderSelect.style.display = 'block';
            initCustomSelects();
        }
        return;
      }
      
            const senderSelect = document.getElementById('sender-crawl-list');
      if (senderSelect) {
        senderSelect.innerHTML = '<option value="" disabled selected hidden>انتخاب کنید...</option>';
        data.data.forEach(item => {
          senderSelect.innerHTML += `<option value="${item.id}">${item.topic} (${item.item_count} رکورد - ${item.platform})</option>`;
        });
        const wrapper = senderSelect.nextElementSibling;
        if (wrapper && wrapper.classList.contains('custom-select-wrapper')) {
            wrapper.remove();
        }
        senderSelect.style.display = 'block';
        initCustomSelects();
      }
      container.innerHTML = '';
            data.data.forEach(item => {
        const card = document.createElement('div');
        card.className = 'db-crawl-card'; card.style.cssText = 'background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; padding: 15px 20px; display: flex; flex-direction: row; justify-content: space-between; align-items: center; gap: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); transition: 0.3s;';
        card.onmouseover = function() { this.style.borderColor = 'rgba(0, 240, 255, 0.3)'; this.style.background = 'rgba(25, 32, 45, 0.8)'; };
        card.onmouseout = function() { this.style.borderColor = 'rgba(255,255,255,0.05)'; this.style.background = 'rgba(18, 23, 33, 0.6)'; };
        
        card.innerHTML = `
          <div style="display: flex; flex-direction: column; gap: 5px; flex: 1;">
            <div>
              <div style="font-weight: bold; color: white; margin-bottom: 2px; font-size: 15px; display: flex; align-items: center; gap: 8px;">
                <i class="ph ph-folder" style="color: var(--accent); font-size: 20px;"></i>
                ${item.topic}
              </div>
              <div style="font-size: 12px; color: var(--text-muted); display: flex; flex-wrap: wrap; gap: 15px;">
                <span style="display: flex; align-items: center; gap: 5px;"><i class="ph ph-app-window" style="font-size:16px;"></i> پلتفرم: <span style="color: #fff;">${item.platform}</span></span>
                <span style="display: flex; align-items: center; gap: 5px;"><i class="ph ph-database" style="font-size:16px;"></i> رکورد: <span style="color: #4ade80;">${item.item_count}</span></span>
                <span style="display: flex; align-items: center; gap: 5px;"><i class="ph ph-clock" style="font-size:16px;"></i> تاریخ: <span style="color: #fff; direction: ltr;">${item.created_at}</span></span>
              </div>
            </div>
          </div>
          <div class="db-crawl-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: nowrap; flex-shrink: 0;">
                        <button class="glow-btn outline green" onclick="window.highlightDbCrawlId = ${item.id}; switchView('view-database', document.querySelectorAll('.sidebar .nav-item')[3]);" style="padding: 6px 12px; font-size: 12px; display: flex; width: max-content; flex-shrink: 0; align-items: center; gap: 6px; white-space: nowrap;">
              <i class="ph ph-database" style="font-size: 16px;"></i> مشاهده در بانک اطلاعاتی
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
  const isConfirmed = await customConfirm("آیا از حذف این کاوش و تمام اطلاعات آن اطمینان دارید؟ این عمل غیرقابل بازگشت است.");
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
    
    loadActiveTasks();
    initMonitorTabs();
    
    const activeView = localStorage.getItem('activeView');
    if (activeView) {
        let el = document.querySelector(`[onclick="switchView('${activeView}', this)"]`);
        switchView(activeView, el, true);
    }
    updateTasksSpinner();
    
    const activeCrawlerTab = localStorage.getItem('activeCrawlerTab');
    if (activeCrawlerTab) {
        // find the element
        let el = document.getElementById('nav-' + activeCrawlerTab) || document.querySelector(`[onclick="switchCrawlerTab('${activeCrawlerTab}', this)"]`);
        if (el) switchCrawlerTab(activeCrawlerTab, el, true);
    }
    
    const activeSettingsTab = localStorage.getItem('activeSettingsTab');
    if (activeSettingsTab) {
        switchSettingsTab(activeSettingsTab, true);
    }
    
    history.replaceState({ action: 'switchView', viewId: activeView || 'view-dashboard' }, "");
    
    // Load Dashboard
    loadDashboardData();
    checkDashboardSession();

    // Eagerly load crawler configurations
    loadCrawlerConfig('divar');
    loadCrawlerConfig('sheypoor');

});

// --- Custom Number Input ---
function adjustPages(delta, inputId = 'divar-pages') {
    const input = document.getElementById(inputId);
    if (!input) return;
    let val = parseInt(input.value) || 1;
    val += delta;
    if (val < 1) val = 1;
    input.value = val;
}


// --- Tasks Spinner Sync ---
function updateTasksSpinner() {
    const spinner = document.getElementById('running-tasks-spinner');
    
    let runningCount = 0;
    let totalCount = 0;
    for (const key in activeTasks) {
        totalCount++;
        if (activeTasks[key].status === 'running') {
            runningCount++;
        }
    }
    
    if (spinner) {
        if (runningCount > 0) {
            spinner.style.animation = 'spin 2s linear infinite';
        } else {
            spinner.style.animation = 'none';
        }
    }
    
    // Update dashboard counter
    const actEl = document.getElementById('stat-active-tasks');
    if(actEl) actEl.innerText = runningCount;
    
    // Hide or show no-tasks-msg
    const noTasksMsg = document.getElementById('no-tasks-msg');
    if (noTasksMsg) {
        if (totalCount > 0) {
            noTasksMsg.style.display = 'none';
        } else {
            noTasksMsg.style.display = 'block';
        }
    }
}


async function deleteDivarSession() {
  const isConfirmed = await customConfirm("آیا مطمئن هستید که می‌خواهید این نشست را حذف کنید؟");
  if (!isConfirmed) return;
  
  const badge = document.getElementById('badge-divar');
  badge.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال حذف...';
  
  try {
    const res = await fetch('api/settings.php?action=delete_divar_token');
    await res.json();
    checkDivarSessionUI();
    checkDashboardSession();
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد");
  }
}

async function deleteSheypoorSession() {
  const isConfirmed = await customConfirm("آیا مطمئن هستید که می‌خواهید نشست شیپور را حذف کنید؟");
  if (!isConfirmed) return;
  
  const badge = document.getElementById('badge-sheypoor');
  if (badge) badge.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال حذف...';
  
  try {
    const res = await fetch('api/settings.php?action=delete_sheypoor_token');
    await res.json();
    checkSheypoorSessionUI();
    checkDashboardSession();
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد");
  }
}

let rubikaTransactionHash = '';

async function checkRubikaSessionUI() {
  const btn = document.querySelector('#rubika-session-action button');
  const badge = document.getElementById('badge-rubika');
  const form = document.getElementById('rubika-session-form');
  const actionDiv = document.getElementById('rubika-session-action');
  
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; margin-left: 5px;"></i> در حال بررسی...';
  
  try {
    const res = await fetch('api/settings.php?action=get_rubika_token');
    const data = await res.json();
    
    if (data.status === 'success') {
      badge.innerHTML = '<span style="color: #4ade80; font-weight: bold; display: inline-flex; align-items: center; gap: 5px;"><i class="ph ph-check-circle"></i> متصل و فعال <i class="ph ph-x" style="color: #ff4d4f; cursor: pointer; margin-right: 10px; font-size: 14px; background: rgba(255,77,79,0.1); border-radius: 50%; padding: 2px;" onclick="deleteRubikaSession()" title="حذف نشست"></i></span>';
      btn.innerHTML = 'بررسی مجدد وضعیت';
      
      form.style.display = 'none';
      
      // Update card border to green
      document.getElementById('card-rubika').style.borderColor = 'rgba(74, 222, 128, 0.4)';
      document.getElementById('card-rubika').style.boxShadow = '0 0 20px rgba(74, 222, 128, 0.1)';
      
    } else {
      badge.innerHTML = '<span style="color: #ff4d4f; font-weight: bold;"><i class="ph ph-warning-circle"></i> یافت نشد / منقضی</span>';
      
      // Hide action button, show form
      actionDiv.style.display = 'none';
      form.style.display = 'block';
      
      // Update card border to red
      document.getElementById('card-rubika').style.borderColor = 'rgba(255, 77, 79, 0.4)';
    }
  } catch(e) {
    alert("خطا در ارتباط با سرور");
    btn.innerHTML = 'بررسی وضعیت نشست روبیکا';
  }
}

async function saveRubikaTokenUI() {
  const token = document.getElementById('input-rubika-token').value;
  if (!token || token.length < 20) {
    alert("لطفاً یک توکن معتبر وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#rubika-session-form button');
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; margin-left: 5px;"></i> در حال ذخیره...';
  
  try {
    const res = await fetch('api/settings.php?action=save_rubika_token', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token: token })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      alert("توکن با موفقیت در هسته سرور ذخیره شد!");
      
      // Reset UI to success state
      document.getElementById('rubika-session-form').style.display = 'none';
      document.getElementById('rubika-session-action').style.display = 'block';
      checkRubikaSessionUI(); // Recheck to show success badge
      
    } else {
      alert("خطا در ذخیره توکن: " + data.message);
      btn.innerHTML = 'ثبت و فعال‌سازی نشست';
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    btn.innerHTML = 'ثبت و فعال‌سازی نشست';
  }
}

async function requestRubikaCode() {
  const phone = document.getElementById('input-rubika-phone').value;
  if (!phone || phone.length < 10) {
    alert("لطفاً یک شماره موبایل معتبر وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#rubika-phone-step button');
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال ارسال...';
  
  try {
    const res = await fetch('api/settings.php?action=request_rubika_code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ phone: phone })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      rubikaTransactionHash = data.transaction_hash;
      document.getElementById('rubika-phone-step').style.display = 'none';
      document.getElementById('rubika-code-step').style.display = 'block';
    } else {
      alert(data.message);
      btn.innerHTML = originalText;
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    btn.innerHTML = originalText;
  }
}

async function verifyRubikaCode() {
  const phone = document.getElementById('input-rubika-phone').value;
  const code = document.getElementById('input-rubika-code').value;
  
  if (!code || code.length < 4) {
    alert("لطفاً کد تایید را وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#rubika-code-step button.glow-btn');
  const originalText = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال تایید...';
  
  try {
    const res = await fetch('api/settings.php?action=verify_rubika_code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ phone: phone, code: code, transaction_hash: rubikaTransactionHash })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      alert("احراز هویت با موفقیت انجام شد و نشست متصل گردید!");
      document.getElementById('rubika-session-form').style.display = 'none';
      document.getElementById('rubika-session-action').style.display = 'block';
      checkRubikaSessionUI();
    } else {
      alert(data.message);
      btn.innerHTML = originalText;
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    btn.innerHTML = originalText;
  }
}

function resetRubikaAuth() {
  document.getElementById('rubika-code-step').style.display = 'none';
  document.getElementById('rubika-phone-step').style.display = 'block';
  document.getElementById('input-rubika-code').value = '';
  document.querySelector('#rubika-phone-step button').innerHTML = 'ارسال کد تایید پیامکی';
}

async function deleteRubikaSession() {
  const isConfirmed = await customConfirm("آیا مطمئن هستید که می‌خواهید این نشست را حذف کنید؟");
  if (!isConfirmed) return;
  
  const badge = document.getElementById('badge-rubika');
  badge.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال حذف...';
  
  try {
    const res = await fetch('api/settings.php?action=delete_rubika_token');
    await res.json();
    checkRubikaSessionUI();
    checkDashboardSession();
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد");
  }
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
    checkDashboardSession();
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد");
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
        container.innerHTML = '<p style="color: var(--text-muted); font-size: 14px;">در حال حاضر هیچ کاوشی ثبت نشده است.</p>';
        const senderSelect = document.getElementById('sender-crawl-list');
        if (senderSelect) {
            senderSelect.innerHTML = '<option value="" disabled selected hidden>بانک اطلاعاتی خالی است</option>';
            const wrapper = senderSelect.nextElementSibling;
            if (wrapper && wrapper.classList.contains('custom-select-wrapper')) {
                wrapper.remove();
            }
            senderSelect.style.display = 'block';
            initCustomSelects();
        }
        return;
      }
      
            const senderSelect = document.getElementById('sender-crawl-list');
      if (senderSelect) {
        senderSelect.innerHTML = '<option value="" disabled selected hidden>انتخاب کنید...</option>';
        data.data.forEach(item => {
          senderSelect.innerHTML += `<option value="${item.id}">${item.topic} (${item.item_count} رکورد - ${item.platform})</option>`;
        });
        const wrapper = senderSelect.nextElementSibling;
        if (wrapper && wrapper.classList.contains('custom-select-wrapper')) {
            wrapper.remove();
        }
        senderSelect.style.display = 'block';
        initCustomSelects();
      }
      container.innerHTML = '';
            data.data.forEach(item => {
        const card = document.createElement('div');
        card.className = 'db-crawl-card'; card.style.cssText = 'background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; padding: 15px 20px; display: flex; flex-direction: row; justify-content: space-between; align-items: center; gap: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); transition: 0.3s;';
        card.onmouseover = function() { this.style.borderColor = 'rgba(0, 240, 255, 0.3)'; this.style.background = 'rgba(25, 32, 45, 0.8)'; };
        card.onmouseout = function() { this.style.borderColor = 'rgba(255,255,255,0.05)'; this.style.background = 'rgba(18, 23, 33, 0.6)'; };
        
        card.innerHTML = `
          <div style="display: flex; flex-direction: column; gap: 5px; flex: 1;">
            <div>
              <div style="font-weight: bold; color: white; margin-bottom: 2px; font-size: 15px; display: flex; align-items: center; gap: 8px;">
                <i class="ph ph-folder" style="color: var(--accent); font-size: 20px;"></i>
                ${item.topic}
              </div>
              <div style="font-size: 12px; color: var(--text-muted); display: flex; flex-wrap: wrap; gap: 15px;">
                <span style="display: flex; align-items: center; gap: 5px;"><i class="ph ph-app-window" style="font-size:16px;"></i> پلتفرم: <span style="color: #fff;">${item.platform}</span></span>
                <span style="display: flex; align-items: center; gap: 5px;"><i class="ph ph-database" style="font-size:16px;"></i> رکورد: <span style="color: #4ade80;">${item.item_count}</span></span>
                <span style="display: flex; align-items: center; gap: 5px;"><i class="ph ph-clock" style="font-size:16px;"></i> تاریخ: <span style="color: #fff; direction: ltr;">${item.created_at}</span></span>
              </div>
            </div>
          </div>
          <div class="db-crawl-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: nowrap; flex-shrink: 0;">
                        <button class="glow-btn outline green" onclick="window.highlightDbCrawlId = ${item.id}; switchView('view-database', document.querySelectorAll('.sidebar .nav-item')[3]);" style="padding: 6px 12px; font-size: 12px; display: flex; width: max-content; flex-shrink: 0; align-items: center; gap: 6px; white-space: nowrap;">
              <i class="ph ph-database" style="font-size: 16px;"></i> مشاهده در بانک اطلاعاتی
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
  const isConfirmed = await customConfirm("آیا از حذف این کاوش و تمام اطلاعات آن اطمینان دارید؟ این عمل غیرقابل بازگشت است.");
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





// --- Global Search ---
const globalSearchIndex = [
  { title: "داشبورد اصلی", icon: "ph-squares-four", keywords: ["خانه", "داشبورد", "اصلی", "home", "dashboard"], action: () => switchView('view-dashboard', document.querySelectorAll('.sidebar .nav-item')[0]) },
  
  { title: "ابزار کاوش هوشمند (کاوشگر)", icon: "ph-robot", keywords: ["کاوشگر", "کاوش", "جستجو", "ربات", "crawler", "شروع", "دیوار", "شیپور"], action: () => { switchView('view-crawler', document.querySelectorAll('.sidebar .nav-item')[1]); switchCrawlerTab('running-crawls', document.getElementById('nav-running-crawls')); } },
  { title: "کاوش جدید (ثبت کاوشگر)", icon: "ph-plus-circle", keywords: ["جدید", "ثبت", "ایجاد", "کاوش", "دیوار", "شیپور", "اضافه"], action: () => { switchView('view-crawler', document.querySelectorAll('.sidebar .nav-item')[1]); switchCrawlerTab('new-crawl', document.querySelectorAll('#view-crawler .inner-nav-item')[0]); } },
  { title: "کاوش‌های در حال انجام", icon: "ph-spinner", keywords: ["در حال انجام", "جاری", "فعال", "running", "active"], action: () => { switchView('view-crawler', document.querySelectorAll('.sidebar .nav-item')[1]); switchCrawlerTab('running-crawls', document.getElementById('nav-running-crawls')); } },
  { title: "تاریخچه کاوش‌ها (پایان یافته)", icon: "ph-clock", keywords: ["پایان یافته", "تاریخچه", "دانلود", "csv", "json", "خروجی", "لیست", "history"], action: () => { switchView('view-crawler', document.querySelectorAll('.sidebar .nav-item')[1]); switchCrawlerTab('all-crawls', document.getElementById('nav-all-crawls')); } },
  
  { title: "بخش ارسال پیام انبوه", icon: "ph-paper-plane-right", keywords: ["ارسال", "پیام", "انبوه", "روبیکا", "بله", "واتساپ", "تلگرام", "کمپین", "sender", "پیامک"], action: () => switchView('view-sender', document.querySelectorAll('.sidebar .nav-item')[2]) },
  
  { title: "بانک اطلاعاتی", icon: "ph-database", keywords: ["بانک اطلاعاتی", "دیتابیس", "نمایش", "جدول", "database", "دیتا", "شماره", "استخراج"], action: () => switchView('view-database', document.querySelectorAll('.sidebar .nav-item')[3]) },
  
  { title: "تنظیمات - پیکربندی کاوشگرها", icon: "ph-gear", keywords: ["تنظیمات", "پیکربندی", "تاخیر", "settings", "config", "تایم اوت", "کاوشگر"], action: () => { switchView('view-settings', document.querySelectorAll('.sidebar .nav-item')[4]); switchSettingsTab('crawler'); } },
  { title: "تنظیمات - پیکربندی پیام‌رسان‌ها", icon: "ph-chat-circle-dots", keywords: ["تنظیمات", "پیام‌رسان", "پلتفرم", "ارسال", "بله", "روبیکا", "واتساپ"], action: () => { switchView('view-settings', document.querySelectorAll('.sidebar .nav-item')[4]); switchSettingsTab('platforms'); } },
  { title: "تنظیمات - نشست‌ها (احراز هویت)", icon: "ph-key", keywords: ["نشست", "اکانت", "توکن", "احراز هویت", "دیوار", "شیپور", "لاگین", "session", "auth", "ورود"], action: () => { switchView('view-settings', document.querySelectorAll('.sidebar .nav-item')[4]); switchSettingsTab('sessions'); } },
  { title: "تنظیمات - مدیریت پروکسی‌ها", icon: "ph-shield-check", keywords: ["پروکسی", "proxy", "socks5", "http", "فیلترشکن", "واتساپ", "تنظیمات"], action: () => { switchView('view-settings', document.querySelectorAll('.sidebar .nav-item')[4]); switchSettingsTab('proxy'); } },
  { title: "تنظیمات - پشتیبان‌گیری و بازگردانی", icon: "ph-database", keywords: ["بکاپ", "پشتیبان", "ریستور", "بازگردانی", "backup", "restore"], action: () => { switchView('view-settings', document.querySelectorAll('.sidebar .nav-item')[4]); switchSettingsTab('backup'); } },
  
  { title: "تغییر رمز عبور", icon: "ph-lock-key", keywords: ["رمز", "عبور", "پسورد", "امنیت", "password"], action: () => openPasswordModal() },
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


function normalizeIranianPhone(rawPhone) {
    if (!rawPhone) return null;
    let s = String(rawPhone).trim();
    if (!s) return null;

    // Convert Persian & Arabic digits to ASCII digits
    const faArMap = {
        '۰':'0','۱':'1','۲':'2','۳':'3','۴':'4','۵':'5','۶':'6','۷':'7','۸':'8','۹':'9',
        '٠':'0','١':'1','٢':'2','٣':'3','٤':'4','٥':'5','٦':'6','٧':'7','٨':'8','٩':'9'
    };
    s = s.replace(/[۰-۹٠-٩]/g, d => faArMap[d] || d);

    const lower = s.toLowerCase();
    const invalidKeywords = ['hidden', 'hidden/none', 'none', 'null', 'undefined', 'ندارد', 'error', 'expired', 'false', 'nan', 'پنهان', 'ناشناس'];
    if (invalidKeywords.includes(lower) || lower.includes('hidden') || lower.includes('none') || lower.includes('xxx') || lower.includes('***') || lower.includes('پنهان') || lower.includes('ندارد')) {
        return null;
    }

    // Keep only digits
    const digits = s.replace(/[^0-9]/g, '');
    if (!digits) return null;

    let res = null;
    // 00989xxxxxxxxx (14 digits) -> 09xxxxxxxxx
    if (digits.startsWith("00989") && digits.length === 14) {
        res = "0" + digits.slice(4);
    }
    // 989xxxxxxxxx (12 digits) -> 09xxxxxxxxx
    else if (digits.startsWith("989") && digits.length === 12) {
        res = "0" + digits.slice(2);
    }
    // 09xxxxxxxxx (11 digits)
    else if (digits.startsWith("09") && digits.length === 11) {
        res = digits;
    }
    // 9xxxxxxxxx (10 digits) -> 09xxxxxxxxx
    else if (digits.startsWith("9") && digits.length === 10) {
        res = "0" + digits;
    }

    // Strictly guarantee it is exactly an 11-digit Iranian mobile number: 09xxxxxxxxx
    if (res && /^09\d{9}$/.test(res)) {
        return res;
    }

    // Discard landlines (021, etc.) and short/malformed strings
    return null;
}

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

    // Check if there is already a running sender task
    for (let tId in activeTasks) {
        if (activeTasks[tId].type === 'sender' && activeTasks[tId].status === 'running') {
            alert("یک فرایند ارسال از قبل در حال اجراست. لطفاً تا پایان آن صبر کنید.");
            return;
        }
    }


    if (platform === 'bale' || platform === 'rubika') {
        try {
            const authRes = await fetch(`api/settings.php?action=get_${platform}_token`);
            const authData = await authRes.json();
            if (authData.status !== 'success') {
                const overlay = document.createElement('div');
                overlay.id = 'auth-error-modal';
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
                
                const pName = platform === 'rubika' ? 'روبیکا' : 'بله';
                
                overlay.innerHTML = `
                    <div style="background: linear-gradient(145deg, rgba(20, 25, 40, 0.9), rgba(10, 15, 25, 0.9)); border: 1px solid rgba(0, 240, 255, 0.2); border-radius: 20px; width: 90%; max-width: 400px; padding: 30px; text-align: center; direction: rtl; box-shadow: 0 20px 50px rgba(0,0,0,0.5); animation: alertPop 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
                        <i class="ph ph-warning-circle" style="font-size: 55px; color: #fbbf24; margin-bottom: 15px; display: inline-block;"></i>
                        <h3 style="color: white; margin-top: 0; font-size: 18px;">نشست منقضی شده</h3>
                        <p style="color: #a0aec0; font-size: 14px; line-height: 1.6; margin-bottom: 25px;">نشست پیام‌رسان ${pName} شما منقضی شده یا هنوز ایجاد نشده است. برای ارسال پیام، ابتدا باید وارد حساب ${pName} شوید.</p>
                        <div style="display: flex; gap: 10px;">
                            <button id="auth-redirect-btn" class="glow-btn" style="flex: 1; width: auto; padding: 12px; font-size: 14px; justify-content: center; margin: 0;">ساخت نشست ${pName}</button>
                            <button id="auth-cancel-btn" style="flex: 1; width: auto; padding: 12px; background: transparent; border: 1px solid rgba(255,255,255,0.3); color: white; border-radius: 30px; font-weight: bold; font-family: inherit; cursor: pointer; transition: 0.3s; font-size: 14px; margin: 0;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background=\'transparent\'">انصراف</button>
                        </div>
                    </div>
                `;
                document.body.appendChild(overlay);
                history.pushState({ authModalOpen: true }, "");
                
                document.getElementById('auth-redirect-btn').onclick = () => {
                    document.body.removeChild(overlay);
                    history.back();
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
                
                document.getElementById('auth-cancel-btn').onclick = () => {
                    document.body.removeChild(overlay);
                    history.back();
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
        const rawLines = rawText.split('\n');
        const seen = new Set();
        let totalInput = 0;
        for (let line of rawLines) {
            const trimmed = line.trim();
            if (!trimmed) continue;
            totalInput++;
            const norm = normalizeIranianPhone(trimmed);
            if (norm && !seen.has(norm)) {
                seen.add(norm);
                numbers.push(norm);
            }
        }
        if (numbers.length === 0) {
            alert("لطفاً حداقل یک شماره موبایل معتبر (با پیش‌شماره 09...) وارد کنید.");
            return;
        }
        const skipped = totalInput - numbers.length;
        if (skipped > 0) {
            showToast("پالایش شماره‌ها", `از مجموع ${totalInput} خط ورودی، ${numbers.length} شماره معتبر استخراج شد (${skipped} مورد نامعتبر یا تکراری حذف شدند).`, 'info');
        }
    } else {
        const crawlId = document.getElementById('sender-crawl-list').value;
        if (!crawlId) {
            alert("لطفاً یک بانک اطلاعاتی را انتخاب کنید.");
            return;
        }
        
        statusBadge.innerText = 'در حال دریافت و پالایش شماره‌ها...';
        statusBadge.style.color = '#fbbf24';
        
        try {
            const res = await fetch(`api/crawls.php?action=download&format=json&id=${crawlId}`);
            const data = await res.json();
            
            const seen = new Set();
            let totalRecords = Array.isArray(data) ? data.length : 0;
            
            if (Array.isArray(data)) {
                for (let item of data) {
                    const norm = normalizeIranianPhone(item.phone);
                    if (norm && !seen.has(norm)) {
                        seen.add(norm);
                        numbers.push(norm);
                    }
                }
            }
            
            if (numbers.length === 0) {
                alert(`در این بانک اطلاعاتی (${totalRecords} رکورد)، هیچ شماره همراه معتبری جهت ارسال پیام یافت نشد (تمامی شماره‌ها پنهان/Hidden، تلفن ثابت یا نامعتبر بودند).`);
                statusBadge.innerText = 'توقف';
                return;
            }
            
            const skipped = totalRecords - numbers.length;
            if (skipped > 0) {
                showToast("پالایش بانک اطلاعاتی", `از ${totalRecords} رکورد، ${numbers.length} شماره همراه معتبر استخراج شد (${skipped} مورد پنهان/نامعتبر/تکراری از لیست ارسال حذف شدند).`, 'info');
            }
        } catch (e) {
            alert("خطا در دریافت لیست کاوش.");
            return;
        }
    }

    statTotal.innerText = numbers.length;
    statSuccess.innerText = '0';
    statFail.innerText = '0';
    logsBox.innerHTML = '';
    
    statusBadge.innerText = 'در حال ارسال...';
    statusBadge.style.color = '#00f0ff';
    
    // Delegate to backend bulk sender so it persists across refreshes
    let currentDelay = 15.0;
    try {
        const configRes = await fetch(`api/crawler_config.php?action=get&platform=${platform}`);
        const configData = await configRes.json();
        if (configData.DELAY_BETWEEN_MESSAGES !== undefined) {
            currentDelay = parseFloat(configData.DELAY_BETWEEN_MESSAGES);
        }
    } catch(e) {}
    
    try {
        const taskId = 'task_' + Date.now();
        const res = await fetch(`api/send_bulk.php?platform=${platform}`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ phone_numbers: numbers, message: message, task_id: taskId, delay: currentDelay })
        });
        const out = await res.json();
        
        const taskName = `ارسال گروهی ${platform === 'rubika' ? 'روبیکا' : platform === 'bale' ? 'بله' : 'واتساپ'}`;
        
        activeTasks[taskId] = {
            name: taskName,
            logs: [`<div style="color: #4ade80;">> [System] آغاز ارسال گروهی به ${numbers.length} شماره معتبر در ${platform}...</div>`],
            status: 'running',
            type: 'sender',
            rawLogs: `[System] آغاز ارسال گروهی به ${numbers.length} شماره معتبر در ${platform}...\n[System] Sending bulk to ${numbers.length} numbers on ${platform}...`
        };
        
        showToast("شروع ارسال", `عملیات ارسال گروهی آغاز شد.`, 'success');
        addNotification("شروع ارسال", `تسک ارسال به ${numbers.length} نفر استارت خورد.`, 'success');
        
        // Add to active tasks sidebar
        const taskList = document.getElementById('active-tasks-list');
        const taskItem = document.createElement('div');
        taskItem.id = `item-${taskId}`;
        taskItem.className = 'task-list-item';
        taskItem.innerHTML = `
          <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
              <div style="font-size: 13px; font-weight: bold; color: white;">${taskName}</div>
              <div style="font-size: 11px; color: var(--accent); margin-top: 5px;" id="status-${taskId}">در حال اجرا...</div>
            </div>
            <div class="stop-task-btn" onclick="stopTask(event, '${taskId}')" style="color: #ff4d4f; font-size: 22px; cursor: pointer; padding: 2px; display: flex; align-items: center; justify-content: center;" title="توقف ارسال">
              <i class="ph ph-stop-circle"></i>
            </div>
          </div>
        `;
        taskItem.style.cssText = 'padding: 12px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; cursor: pointer; transition: 0.3s;';
        taskItem.onclick = () => { selectTask(taskId); };
        taskList.appendChild(taskItem);
        
        selectTask(taskId);
        startPollingTask(taskId);
        updateTasksSpinner();
        
        const stopBtn = document.getElementById('btn-stop-sending');
        const headerStopBtn = document.getElementById('btn-header-stop-sender');
        const clearBtn = document.getElementById('btn-clear-sender');
        const headerClearBtn = document.getElementById('btn-header-clear-sender');
        if (stopBtn) stopBtn.style.display = 'flex';
        if (headerStopBtn) headerStopBtn.style.display = 'inline-flex';
        if (clearBtn) clearBtn.style.display = 'none';
        if (headerClearBtn) headerClearBtn.style.display = 'none';
        
    } catch(e) {
        alert("خطا در شروع عملیات ارسال");
        if (statusBadge) statusBadge.innerText = 'توقف';
    }
}

async function stopCurrentSending() {
    let runningSenderTaskId = null;
    for (let tId in activeTasks) {
        if (activeTasks[tId].type === 'sender' && activeTasks[tId].status === 'running') {
            runningSenderTaskId = tId;
            break;
        }
    }
    
    const stopBtn = document.getElementById('btn-stop-sending');
    const headerStopBtn = document.getElementById('btn-header-stop-sender');
    const clearBtn = document.getElementById('btn-clear-sender');
    const headerClearBtn = document.getElementById('btn-header-clear-sender');
    const startBtn = document.getElementById('btn-start-sending');
    
    if (stopBtn) {
        stopBtn.disabled = true;
        stopBtn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; font-size: 18px;"></i> در حال توقف ارسال...';
    }
    if (headerStopBtn) {
        headerStopBtn.disabled = true;
        headerStopBtn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال توقف...';
    }

    try {
        if (runningSenderTaskId) {
            await fetch('api/stop_task.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ task_id: runningSenderTaskId, type: 'sender' })
            });
            if (activeTasks[runningSenderTaskId]) {
                activeTasks[runningSenderTaskId].status = 'stopped';
            }
        } else {
            const res = await fetch('api/active_tasks.php');
            const data = await res.json();
            if (data.status === 'success') {
                for (let tId in data.tasks) {
                    if (data.tasks[tId].type === 'sender' && data.tasks[tId].status === 'running') {
                        await fetch('api/stop_task.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ task_id: tId, type: 'sender' })
                        });
                        if (activeTasks[tId]) activeTasks[tId].status = 'stopped';
                    }
                }
            }
        }
        
        showToast("توقف ارسال", "عملیات ارسال پیام با موفقیت متوقف شد.", "error");
        addNotification("توقف دستی ارسال", "عملیات ارسال پیام به درخواست شما متوقف گردید.", "error");
        
        const badge = document.getElementById('sender-status-badge');
        if (badge) {
            badge.innerText = 'متوقف شد';
            badge.style.color = '#ff4d4f';
        }

        if (clearBtn) clearBtn.style.display = 'flex';
        if (headerClearBtn) headerClearBtn.style.display = 'inline-flex';
        
        if (runningSenderTaskId && activeTasks[runningSenderTaskId]) {
            updateSenderGUI(runningSenderTaskId, activeTasks[runningSenderTaskId].rawLogs || '');
        } else {
            const currentTermLogs = document.getElementById('sender-logs')?.innerText || '';
            const logsToUse = (lastSenderLogsText && lastSenderLogsText.length > 20) ? lastSenderLogsText : currentTermLogs;
            updateSenderGUI(runningSenderTaskId || lastSenderTaskId, logsToUse);
        }
    } catch (e) {
        console.error(e);
        alert("خطا در توقف عملیات ارسال");
    } finally {
        if (stopBtn) {
            stopBtn.style.display = 'none';
            stopBtn.disabled = false;
            stopBtn.innerHTML = '<i class="ph ph-stop-circle" style="font-size: 18px;"></i> توقف ارسال پیام';
        }
        if (headerStopBtn) {
            headerStopBtn.style.display = 'none';
            headerStopBtn.disabled = false;
            headerStopBtn.innerHTML = '<i class="ph ph-stop-circle"></i> توقف ارسال';
        }
        if (startBtn) {
            startBtn.disabled = false;
            startBtn.style.display = 'flex';
        }
        updateTasksSpinner();
    }
}






async function saveCrawlerConfig(platform, btn) {
  const original = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> ذخیره...';
  
  let payload = {};
  if (platform === 'divar') {
    payload.delay = document.getElementById('config-divar-delay').value;
  } else if (platform === 'sheypoor') {
    payload.delay = document.getElementById('config-sheypoor-delay').value;
  } else if (platform === 'bale') {
    payload.delay = document.getElementById('config-bale-delay').value;
  } else if (platform === 'rubika') {
    payload.delay = document.getElementById('config-rubika-delay').value;
  } else if (platform === 'whatsapp') {
    payload.delay = document.getElementById('config-whatsapp-delay').value;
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


// -----------------------------------------------------------------------------
// WhatsApp Auth Logic
// -----------------------------------------------------------------------------

async function checkWhatsappSessionUI() {
    const btn   = document.querySelector('#whatsapp-session-action button');
    const badge = document.getElementById('badge-whatsapp');
    const form  = document.getElementById('whatsapp-session-form');
    const actionDiv = document.getElementById('whatsapp-session-action');

    btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; margin-left:5px;"></i> در حال بررسی...';

    try {
        const res = await fetch('api/settings.php?action=get_whatsapp_token');
        const data = await res.json();

        if (data.status === 'success') {
            badge.innerHTML = `<span style="color:#4ade80;font-weight:bold;">
                <i class="ph ph-check-circle"></i> متصل و فعال <i class="ph ph-x" style="color:#ff4d4f;cursor:pointer;margin-right:10px;" onclick="deleteWhatsappSession()" title="حذف نشست"></i>
            </span>`;
            btn.innerHTML = 'بررسی مجدد وضعیت';
            form.style.display = 'none';
            document.getElementById('card-whatsapp').style.borderColor = 'rgba(74,222,128,0.4)';
            document.getElementById('card-whatsapp').style.boxShadow = '0 0 20px rgba(74,222,128,0.1)';
        } else {
            badge.innerHTML = `<span style="color:#ff4d4f;font-weight:bold;"><i class="ph ph-warning-circle"></i> یافت نشد / منقضی</span>`;
            actionDiv.style.display = 'none';
            form.style.display = 'block';
            document.getElementById('card-whatsapp').style.borderColor = 'rgba(255,77,79,0.4)';
        }
        checkDashboardSession();
    } catch (e) {
        alert("خطا در ارتباط با سرور");
        btn.innerHTML = 'بررسی وضعیت نشست واتساپ';
    }
}

async function requestWhatsappCode() {
    const phone = document.getElementById('whatsapp-phone-input').value;
    if (!phone || phone.length < 10) {
        alert("لطفاً یک شماره موبایل معتبر وارد کنید.");
        return;
    }

    const btn = document.querySelector('#whatsapp-phone-step button');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال دریافت کد اتصال...';

    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 85000);

    try {
        const res = await fetch('api/settings.php?action=request_whatsapp_code', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ phone }),
            signal: controller.signal
        });
        clearTimeout(timeoutId);
        const data = await res.json();

        if (data.status === 'success') {
            document.getElementById('whatsapp-pairing-code').innerText = data.code;
            document.getElementById('whatsapp-phone-step').style.display = 'none';
            document.getElementById('whatsapp-code-step').style.display = 'block';
            if (whatsappPollingInterval) clearInterval(whatsappPollingInterval);
            whatsappPollingInterval = setInterval(checkWhatsappStatusContinuous, 2000);
        } else {
            alert(data.message || "خطا در دریافت کد اتصال");
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (e) {
        clearTimeout(timeoutId);
        if (e.name === 'AbortError') {
            alert("زمان پاسخگویی سرویس واتساپ به پایان رسید. لطفاً مجدداً امتحان کنید.");
        } else {
            alert("ارتباط با سرور برقرار نشد: " + (e.message || ""));
        }
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

let whatsappPollingInterval = null;

async function checkWhatsappStatusContinuous() {
    const btn = document.getElementById('whatsapp-wait-btn');
    if (btn) btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال تایید اتصال...';
    try {
        const res = await fetch('api/settings.php?action=check_whatsapp_status');
        const data = await res.json();
        
        if (data.status === 'success') {
            clearInterval(whatsappPollingInterval);
            alert("نشست واتساپ با موفقیت فعال شد!");
            document.getElementById('whatsapp-session-form').style.display = 'none';
            document.getElementById('whatsapp-session-action').style.display = 'block';
            checkWhatsappSessionUI();
            checkDashboardSession();
        } else if (data.status === 'error') {
            clearInterval(whatsappPollingInterval);
            alert("پروسه ورود متوقف شد یا با خطا مواجه شد.");
            resetWhatsappAuth();
        }
    } catch (e) {
        // ignore fetch error in interval
    }
}

function resetWhatsappAuth() {
    if (whatsappPollingInterval) clearInterval(whatsappPollingInterval);
    document.getElementById('whatsapp-phone-step').style.display = 'block';
    document.getElementById('whatsapp-code-step').style.display = 'none';
    const btn = document.querySelector('#whatsapp-phone-step button');
    if (btn) {
        btn.disabled = false;
        btn.innerHTML = 'دریافت کد اتصال';
    }
    fetch('api/settings.php?action=reset_whatsapp_auth').catch(() => {});
}

async function deleteWhatsappSession() {
    const isConfirmed = await customConfirm("آیا مطمئن هستید که می‌خواهید این نشست را حذف کنید؟");
    if (!isConfirmed) return;

    const badge = document.getElementById('badge-whatsapp');
    badge.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> در حال خروج...';

    try {
        await fetch('api/settings.php?action=delete_whatsapp_token');
        checkWhatsappSessionUI();
        checkDashboardSession();
    } catch (e) {
        alert("ارتباط با سرور برقرار نشد");
    }
}


// --- Database Functions ---
async function loadDatabaseCrawls() {
  const container = document.getElementById('database-container');
  if(!container) return;
  
  container.innerHTML = '<p style="color: var(--text-muted); font-size: 14px;">در حال بارگذاری...</p>';
  
  try {
    const res = await fetch('api/crawls.php?action=list');
    const data = await res.json();
    
    if (data.status === 'success') {
      if (data.data.length === 0) {
        container.innerHTML = '<p style="color: var(--text-muted); font-size: 14px;">در حال حاضر هیچ کاوشی ثبت نشده است.</p>';
        const senderSelect = document.getElementById('sender-crawl-list');
        if (senderSelect) {
            senderSelect.innerHTML = '<option value="" disabled selected hidden>بانک اطلاعاتی خالی است</option>';
            const wrapper = senderSelect.nextElementSibling;
            if (wrapper && wrapper.classList.contains('custom-select-wrapper')) {
                wrapper.remove();
            }
            senderSelect.style.display = 'block';
            initCustomSelects();
        }
        return;
      }
      
      container.innerHTML = '';
            data.data.forEach(item => {
        const card = document.createElement('div');
        card.id = 'db-crawl-card-' + item.id;
        card.className = 'db-crawl-card';
        card.style.cssText = 'background: rgba(18, 23, 33, 0.6); border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; padding: 15px 20px; display: flex; flex-direction: row; justify-content: space-between; align-items: center; gap: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); transition: 0.3s;';
        card.onmouseover = function() { this.style.borderColor = 'rgba(0, 240, 255, 0.3)'; this.style.background = 'rgba(25, 32, 45, 0.8)'; };
        card.onmouseout = function() { this.style.borderColor = 'rgba(255,255,255,0.05)'; this.style.background = 'rgba(18, 23, 33, 0.6)'; };
        
        card.innerHTML = `
          <div style="display: flex; flex-direction: column; gap: 5px; flex: 1;">
            <div>
              <div style="font-weight: bold; color: white; margin-bottom: 2px; font-size: 15px; display: flex; align-items: center; gap: 8px;">
                <i class="ph ph-folder" style="color: var(--accent); font-size: 20px;"></i>
                ${item.topic}
              </div>
              <div style="font-size: 12px; color: var(--text-muted); display: flex; flex-wrap: wrap; gap: 15px;">
                <span style="display: flex; align-items: center; gap: 5px;"><i class="ph ph-app-window" style="font-size:16px;"></i> پلتفرم: <span style="color: #fff;">${item.platform}</span></span>
                <span style="display: flex; align-items: center; gap: 5px;"><i class="ph ph-database" style="font-size:16px;"></i> رکورد: <span style="color: #4ade80;">${item.item_count}</span></span>
                <span style="display: flex; align-items: center; gap: 5px;"><i class="ph ph-clock" style="font-size:16px;"></i> تاریخ: <span style="color: #fff; direction: ltr;">${item.created_at}</span></span>
              </div>
            </div>
          </div>
          <div class="db-crawl-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: nowrap; flex-shrink: 0;">
            <button class="glow-btn outline yellow" onclick="previewCsv(${item.id})" style="padding: 6px 12px; font-size: 12px; display: flex; width: max-content; flex-shrink: 0; align-items: center; gap: 6px; white-space: nowrap;">
              <i class="ph ph-eye" style="font-size: 16px;"></i> نمایش
            </button>
            <a href="api/crawls.php?action=download&format=json&id=${item.id}" target="_blank" class="glow-btn outline" style="padding: 6px 12px; font-size: 12px; text-decoration: none; display: flex; width: max-content; flex-shrink: 0; align-items: center; gap: 6px; white-space: nowrap;">
              <i class="ph ph-file-code" style="font-size: 16px;"></i> فایل JSON
            </a>
            <a href="api/crawls.php?action=download&format=csv&id=${item.id}" target="_blank" class="glow-btn outline green" style="padding: 6px 12px; font-size: 12px; text-decoration: none; display: flex; width: max-content; flex-shrink: 0; align-items: center; gap: 6px; white-space: nowrap;">
              <i class="ph ph-file-csv" style="font-size: 16px;"></i> فایل CSV
            </a>
            <button class="glow-btn outline red" onclick="deleteCrawl(${item.id})" style="padding: 6px 12px; font-size: 12px;  display: flex; width: max-content; flex-shrink: 0; align-items: center; gap: 6px; white-space: nowrap;">
              <i class="ph ph-trash" style="font-size: 16px;"></i> حذف
            </button>
          </div>
        `;
        container.appendChild(card);
      });
      
      if (window.highlightDbCrawlId) {
          const targetCard = document.getElementById('db-crawl-card-' + window.highlightDbCrawlId);
          if (targetCard) {
              targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
              targetCard.style.animation = 'highlightGlow 2s ease-out';
          }
          window.highlightDbCrawlId = null; // reset
      }
    }
  } catch (e) {
    container.innerHTML = '<p style="color: #ff4d4f; font-size: 14px;">خطا در دریافت اطلاعات از سرور.</p>';
  }
}

// ==========================================
// --- Database Import & Merge Functions ---
// ==========================================

function openImportDatabaseModal(fromPopState = false) {
  const modal = document.getElementById('import-db-modal');
  if (!modal) return;

  const fileInput = document.getElementById('input-import-json-file');
  if (fileInput) fileInput.value = '';

  const labelEl = document.getElementById('label-import-json');
  if (labelEl) labelEl.textContent = 'کلیک کنید یا فایل JSON را اینجا بکشید';

  const sublabelEl = document.getElementById('sublabel-import-json');
  if (sublabelEl) {
    sublabelEl.textContent = 'فایل‌های استخراج‌شده آگهی‌ها (*.json)';
    sublabelEl.style.color = 'var(--text-muted)';
  }

  const dropzone = document.getElementById('dropzone-import-json');
  if (dropzone) {
    dropzone.style.borderColor = 'rgba(0, 240, 255, 0.25)';
    dropzone.style.background = 'rgba(0,0,0,0.3)';
    initImportDropzone();
  }

  const topicInput = document.getElementById('input-import-topic');
  if (topicInput) topicInput.value = '';

  const detectedInfo = document.getElementById('import-detected-info');
  if (detectedInfo) detectedInfo.style.display = 'none';

  modal.style.display = 'flex';
  setTimeout(() => modal.classList.add('show'), 10);

  if (!fromPopState) {
    history.pushState({ importModalOpen: true }, "");
  }
}

function closeImportDatabaseModal(fromPopState = false) {
  const modal = document.getElementById('import-db-modal');
  if (!modal) return;
  modal.classList.remove('show');
  setTimeout(() => { modal.style.display = 'none'; }, 250);
  if (!fromPopState && history.state && history.state.importModalOpen) {
    history.back();
  }
}

function onImportJsonSelected(input) {
  const file = input.files && input.files[0];
  const labelEl = document.getElementById('label-import-json');
  const sublabelEl = document.getElementById('sublabel-import-json');
  const dropzone = document.getElementById('dropzone-import-json');
  const detectedInfo = document.getElementById('import-detected-info');
  const detectedText = document.getElementById('import-detected-text');
  const topicInput = document.getElementById('input-import-topic');

  if (!file) return;

  const sizeKB = (file.size / 1024).toFixed(1);
  const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
  const displaySize = file.size > 1024 * 1024 ? `${sizeMB} MB` : `${sizeKB} KB`;

  if (labelEl) {
    labelEl.innerHTML = `<span style="color: #4ade80; font-weight: bold;">✔ فایل انتخاب شد:</span> ${file.name}`;
  }
  if (sublabelEl) {
    sublabelEl.innerHTML = `حجم فایل: <strong style="color: #fff;">${displaySize}</strong>`;
  }
  if (dropzone) {
    dropzone.style.borderColor = 'rgba(74, 222, 128, 0.6)';
    dropzone.style.background = 'rgba(74, 222, 128, 0.05)';
  }

  // Auto-fill topic with file name if topic is empty
  const baseName = file.name.replace(/\.[^/.]+$/, "");
  if (topicInput && (!topicInput.value || topicInput.value.trim() === '')) {
    topicInput.value = baseName;
  }

  // Read and validate JSON
  const reader = new FileReader();
  reader.onload = function(e) {
    try {
      const parsed = JSON.parse(e.target.result);
      let count = 0;
      if (Array.isArray(parsed)) {
        count = parsed.length;
      } else if (parsed && parsed.data && Array.isArray(parsed.data)) {
        count = parsed.data.length;
      } else if (parsed && parsed.crawls && Array.isArray(parsed.crawls)) {
        count = parsed.crawls.reduce((acc, c) => acc + (c.item_count || (c.data ? c.data.length : 0)), 0);
      } else if (typeof parsed === 'object') {
        count = 1;
      }

      if (detectedInfo && detectedText) {
        detectedText.textContent = `تعداد ${count} رکورد با ساختار معتبر در فایل شناسایی شد.`;
        detectedInfo.style.background = 'rgba(74, 222, 128, 0.1)';
        detectedInfo.style.borderColor = 'rgba(74, 222, 128, 0.25)';
        detectedInfo.style.color = '#4ade80';
        detectedInfo.style.display = 'flex';
      }
    } catch (err) {
      if (detectedInfo && detectedText) {
        detectedText.textContent = 'هشدار: ساختار فایل JSON ممکن است دارای اشکال نگارشی باشد.';
        detectedInfo.style.background = 'rgba(255, 77, 79, 0.1)';
        detectedInfo.style.borderColor = 'rgba(255, 77, 79, 0.3)';
        detectedInfo.style.color = '#ff4d4f';
        detectedInfo.style.display = 'flex';
      }
    }
  };
  reader.readAsText(file.slice(0, 500000));
}

function initImportDropzone() {
  const dropzone = document.getElementById('dropzone-import-json');
  const input = document.getElementById('input-import-json-file');
  if (!dropzone || !input || dropzone._dragInitDone) return;
  dropzone._dragInitDone = true;

  ['dragenter', 'dragover'].forEach(eventName => {
    dropzone.addEventListener(eventName, (e) => {
      e.preventDefault();
      e.stopPropagation();
      dropzone.style.borderColor = 'var(--accent)';
      dropzone.style.background = 'rgba(0, 240, 255, 0.08)';
    }, false);
  });

  ['dragleave', 'drop'].forEach(eventName => {
    dropzone.addEventListener(eventName, (e) => {
      e.preventDefault();
      e.stopPropagation();
      dropzone.style.borderColor = '';
      dropzone.style.background = 'rgba(0, 0, 0, 0.3)';
    }, false);
  });

  dropzone.addEventListener('drop', (e) => {
    const dt = e.dataTransfer;
    const files = dt.files;
    if (files && files.length) {
      input.files = files;
      onImportJsonSelected(input);
    }
  }, false);
}

async function submitImportDatabase(btn) {
  const fileInput = document.getElementById('input-import-json-file');
  const file = fileInput ? fileInput.files[0] : null;

  if (!file) {
    alert('لطفاً ابتدا فایل JSON بانک اطلاعاتی را انتخاب کنید.');
    return;
  }

  const topicInput = document.getElementById('input-import-topic');
  const topic = topicInput ? topicInput.value.trim() : '';
  if (!topic) {
    alert('لطفاً یک نام یا عنوان برای بانک اطلاعاتی وارد کنید.');
    return;
  }

  const platformSelect = document.getElementById('select-import-platform');
  const platform = platformSelect ? platformSelect.value : 'سفارشی';

  const originalContent = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; font-size: 16px;"></i> در حال ثبت...';
  }

  const formData = new FormData();
  formData.append('json_file', file);
  formData.append('topic', topic);
  formData.append('platform', platform);

  try {
    const res = await fetch('api/crawls.php?action=import', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    if (data.status === 'success') {
      closeImportDatabaseModal();
      showToast('بارگزاری موفق', data.message || 'بانک اطلاعاتی ثبت شد.', 'success');
      loadDatabaseCrawls();
    } else {
      alert('خطا در بارگزاری: ' + (data.message || 'خطای سرور'));
    }
  } catch (err) {
    alert('خطا در برقراری ارتباط با سرور: ' + err.message);
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = originalContent;
    }
  }
}

// --- Merge Databases Logic ---

async function openMergeDatabasesModal(fromPopState = false) {
  const modal = document.getElementById('merge-db-modal');
  const container = document.getElementById('merge-db-list-container');
  const newTopicInput = document.getElementById('input-merge-new-topic');
  const selectAllChk = document.getElementById('chk-merge-select-all');

  if (!modal || !container) return;

  if (newTopicInput) newTopicInput.value = '';
  if (selectAllChk) selectAllChk.checked = false;
  updateMergeSelectionCount();

  container.innerHTML = '<p style="color: var(--text-muted); font-size: 12px; text-align: center; margin: 20px 0;"><i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; font-size: 18px; display: block; margin-bottom: 5px;"></i> در حال دریافت لیست بانک‌ها...</p>';

  modal.style.display = 'flex';
  setTimeout(() => modal.classList.add('show'), 10);

  if (!fromPopState) {
    history.pushState({ mergeModalOpen: true }, "");
  }

  try {
    const res = await fetch('api/crawls.php?action=list');
    const data = await res.json();

    if (data.status === 'success' && Array.isArray(data.data) && data.data.length > 0) {
      container.innerHTML = '';
      data.data.forEach(item => {
        const row = document.createElement('label');
        row.style.cssText = 'display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; cursor: pointer; transition: 0.2s;';
        row.onmouseover = function() { this.style.background = 'rgba(255,255,255,0.07)'; };
        row.onmouseout = function() { this.style.background = 'rgba(255,255,255,0.03)'; };

        row.innerHTML = `
          <div style="display: flex; align-items: center; gap: 9px; min-width: 0;">
            <input type="checkbox" class="merge-crawl-checkbox" value="${item.id}" data-count="${item.item_count}" onchange="updateMergeSelectionCount()" style="accent-color: #a855f7; width: 16px; height: 16px; cursor: pointer; flex-shrink: 0;">
            <span style="color: white; font-size: 13px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${item.topic}</span>
          </div>
          <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; flex-shrink: 0;">
            <span style="color: var(--text-muted);">${item.platform}</span>
            <span style="background: rgba(74, 222, 128, 0.15); color: #4ade80; padding: 2px 7px; border-radius: 6px; font-weight: 500;">${item.item_count} رکورد</span>
          </div>
        `;
        container.appendChild(row);
      });
    } else {
      container.innerHTML = '<p style="color: var(--text-muted); font-size: 13px; text-align: center; margin: 25px 0;">بانک اطلاعاتی برای ترکیب یافت نشد.</p>';
    }
  } catch (err) {
    container.innerHTML = '<p style="color: #ff4d4f; font-size: 13px; text-align: center; margin: 25px 0;">خطا در دریافت لیست بانک‌ها.</p>';
  }
}

function closeMergeDatabasesModal(fromPopState = false) {
  const modal = document.getElementById('merge-db-modal');
  if (!modal) return;
  modal.classList.remove('show');
  setTimeout(() => { modal.style.display = 'none'; }, 250);
  if (!fromPopState && history.state && history.state.mergeModalOpen) {
    history.back();
  }
}

function toggleSelectAllMerge(master) {
  const checkboxes = document.querySelectorAll('.merge-crawl-checkbox');
  checkboxes.forEach(chk => {
    chk.checked = master.checked;
  });
  updateMergeSelectionCount();
}

function updateMergeSelectionCount() {
  const checkboxes = document.querySelectorAll('.merge-crawl-checkbox:checked');
  const countEl = document.getElementById('merge-selection-count');
  const newTopicInput = document.getElementById('input-merge-new-topic');
  if (!countEl) return;

  let totalRecords = 0;
  const names = [];
  checkboxes.forEach(chk => {
    totalRecords += parseInt(chk.getAttribute('data-count') || '0', 10);
    const nameSpan = chk.parentElement ? chk.parentElement.querySelector('span') : null;
    if (nameSpan) names.push(nameSpan.textContent.trim());
  });

  const numSelected = checkboxes.length;
  countEl.textContent = `${numSelected} بانک (${totalRecords} رکورد) انتخاب شده`;

  if (newTopicInput && (!newTopicInput.value || newTopicInput.value.startsWith('بانک تجمیعی'))) {
    if (numSelected >= 2) {
      newTopicInput.value = `بانک تجمیعی (${names.slice(0, 2).join(' + ')}${names.length > 2 ? ' و...' : ''})`;
    } else {
      newTopicInput.value = '';
    }
  }
}

async function submitMergeDatabases(btn) {
  const checkedBoxes = document.querySelectorAll('.merge-crawl-checkbox:checked');
  const ids = Array.from(checkedBoxes).map(chk => parseInt(chk.value, 10));

  if (ids.length < 2) {
    alert('لطفاً حداقل ۲ بانک اطلاعاتی را برای ترکیب انتخاب کنید.');
    return;
  }

  const topicInput = document.getElementById('input-merge-new-topic');
  const newTopic = topicInput ? topicInput.value.trim() : '';

  if (!newTopic) {
    alert('لطفاً یک نام دلخواه برای بانک اطلاعاتی جدید وارد کنید.');
    return;
  }

  const removeDuplicates = document.getElementById('chk-merge-dedup')?.checked ? true : false;

  const originalContent = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; font-size: 16px;"></i> در حال ایجاد...';
  }

  try {
    const res = await fetch('api/crawls.php?action=merge', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        ids: ids,
        new_topic: newTopic,
        remove_duplicates: removeDuplicates,
        platform: 'ترکیبی'
      })
    });
    const data = await res.json();

    if (data.status === 'success') {
      let msg = data.message || 'بانک تجمیعی جدید ایجاد شد.';
      if (data.duplicates_removed > 0) {
        msg += ` (${data.duplicates_removed} رکورد تکراری حذف گردید)`;
      }
      closeMergeDatabasesModal();
      showToast('ترکیب موفق', msg, 'success');
      loadDatabaseCrawls();
    } else {
      alert('خطا در ترکیب بانک‌ها: ' + (data.message || 'خطای ناشناخته'));
    }
  } catch (err) {
    alert('خطا در برقراری ارتباط با سرور: ' + err.message);
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = originalContent;
    }
  }
}


function closeCsvPreviewModal(fromPopState = false) {
    const modal = document.getElementById('csv-preview-modal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('show');
    }
    if (!fromPopState && history.state && history.state.csvPreviewModalOpen) {
        history.back();
    }
}

async function previewCsv(id, fromPopState = false) {
    const modal = document.getElementById('csv-preview-modal');
    const content = document.getElementById('csv-preview-content');
    
    modal.style.display = 'flex';
    modal.classList.add('show');
    
    if (!fromPopState) {
        history.pushState({ csvPreviewModalOpen: true, previewId: id }, "");
    }
    
    content.innerHTML = '<div style="padding: 20px; text-align: center; color: var(--text-muted);"><i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; font-size: 24px; margin-bottom: 10px; display: block;"></i> در حال دریافت اطلاعات...</div>';
    
    try {
        const res = await fetch(`api/crawls.php?action=download&format=json&id=${id}`);
        const data = await res.json();
        
        if (!data || data.length === 0) {
            content.innerHTML = '<div style="padding: 20px; text-align: center; color: var(--text-muted);">فایل خالی است.</div>';
            // alert("فایل خالی است");
            return;
        }
        
        let html = '<table style="width: 100%; border-collapse: collapse; text-align: right; color: white; font-size: 13px;">';
        
        // Filter out useless columns like 'raw'
        const headers = Object.keys(data[0]).filter(h => h !== 'raw' && h !== 'post_id');
        
        const dict = {
            'title': 'عنوان',
            'city': 'شهر/محله',
            'city_name': 'استان/منطقه',
            'price': 'قیمت',
            'phone': 'شماره تماس',
            'url': 'لینک',
            'image_url': 'تصویر',
            'description': 'توضیحات',
            'source': 'پلتفرم (منبع)',
            'name': 'نام',
            'username': 'نام کاربری',
            'bio': 'بیوگرافی'
        };
        html += '<thead style="background: #161c27; position: sticky; top: 0; z-index: 10; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.3);"><tr>';
        headers.forEach(h => {
            let thName = dict[h] || h;
            html += `<th style="padding: 12px 15px; border-bottom: 1px solid rgba(255,255,255,0.1); white-space: nowrap; color: var(--accent);">${thName}</th>`;
        });
        html += '</tr></thead><tbody>';
        
        // Rows
        const limit = Math.min(data.length, 50);
        for (let i = 0; i < limit; i++) {
            html += '<tr style="border-bottom: 1px solid rgba(255,255,255,0.02); transition: background 0.2s;" onmouseover="this.style.background=\'rgba(255,255,255,0.05)\'" onmouseout="this.style.background=\'transparent\'">';
            headers.forEach(h => {
                let val = data[i][h];
                if (val === null || val === undefined) val = '';
                
                if (h === 'url' && String(val).startsWith('http')) {
                    val = `<a href="${val}" target="_blank" style="color: #4ade80; text-decoration: none;">لینک</a>`;
                } else if (h === 'image_url' && String(val).startsWith('http')) {
                    val = `<a href="${val}" target="_blank"><img src="${val}" style="max-width: 40px; max-height: 40px; border-radius: 4px; object-fit: cover;"></a>`;
                } else {
                    val = String(val).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    if(val.length > 80) val = val.substring(0, 80) + '...';
                }
                
                html += `<td style="padding: 10px 15px; max-width: 200px; white-space: normal; overflow: hidden; text-overflow: ellipsis; word-wrap: break-word;">${val}</td>`;
            });
            html += '</tr>';
        }
        
        html += '</tbody></table>';
        if (data.length > 50) {
            html += '<div style="padding: 15px; text-align: center; color: var(--text-muted); font-size: 12px; border-top: 1px solid rgba(255,255,255,0.05);">تنها ۵۰ رکورد اول جهت پیش‌نمایش نشان داده شده است. فایل کامل را دانلود کنید.</div>';
        }
        
        content.innerHTML = html;
        
    } catch(e) {
        content.innerHTML = '<div style="padding: 20px; text-align: center; color: #ff4d4f;">خطا در دریافت اطلاعات پیش‌نمایش: ' + e.message + '</div>';
        // alert("خطا: " + e.message);
    }
}

// Mobile Sidebar Logic
function toggleMobileSidebar(fromPopState = false) {
  const sidebar = document.querySelector('.sidebar');
  const backdrop = document.getElementById('mobile-sidebar-backdrop');
  if(sidebar && backdrop) {
    sidebar.classList.toggle('open');
    if(sidebar.classList.contains('open')) {
      backdrop.style.display = 'block';
      setTimeout(() => backdrop.style.opacity = '1', 10);
      if(!fromPopState) {
        history.pushState({ sidebarOpen: true }, "");
      }
    } else {
      backdrop.style.opacity = '0';
      setTimeout(() => backdrop.style.display = 'none', 300);
      if(!fromPopState && history.state && history.state.sidebarOpen) {
        history.back();
      }
    }
  }
}

window.addEventListener('popstate', (e) => {
  const state = e.state || {};
  let handled = false;
  
  const sidebar = document.querySelector('.sidebar');
  if (sidebar && sidebar.classList.contains('open') && !state.sidebarOpen) {
    toggleMobileSidebar(true);
    handled = true;
  }
  
  const profileMenu = document.getElementById('profile-menu');
  if (profileMenu && profileMenu.classList.contains('show') && !state.profileMenuOpen) {
    toggleProfileMenu(true);
    handled = true;
  }
  
  const notifMenu = document.getElementById('notif-menu');
  if (notifMenu && notifMenu.classList.contains('show') && !state.notifMenuOpen) {
    toggleNotifMenu(true);
    handled = true;
  }
  
  const pwdModal = document.getElementById('password-modal');
  if (pwdModal && pwdModal.classList.contains('show') && !state.passwordModalOpen) {
    closePasswordModal(true);
    handled = true;
  }
  
  const csvModal = document.getElementById('csv-preview-modal');
  if (csvModal && csvModal.classList.contains('show') && !state.csvPreviewModalOpen) {
    closeCsvPreviewModal(true);
    handled = true;
  }

  const importModal = document.getElementById('import-db-modal');
  if (importModal && (importModal.classList.contains('show') || importModal.style.display === 'flex') && !state.importModalOpen) {
    closeImportDatabaseModal(true);
    handled = true;
  }

  const mergeModal = document.getElementById('merge-db-modal');
  if (mergeModal && (mergeModal.classList.contains('show') || mergeModal.style.display === 'flex') && !state.mergeModalOpen) {
    closeMergeDatabasesModal(true);
    handled = true;
  }
  
  const alertModal = document.getElementById('custom-alert-modal');
  if (alertModal && alertModal.classList.contains('show') && !state.customAlertOpen) {
    closeCustomAlert(true);
    handled = true;
  }
  
  const confirmModal = document.getElementById('custom-confirm-modal');
  if (confirmModal && confirmModal.classList.contains('show') && !state.customConfirmOpen) {
    closeCustomConfirm(false, true);
    handled = true;
  }
  
  const authModal = document.getElementById('auth-error-modal');
  if (authModal && !state.authModalOpen) {
    authModal.remove();
    handled = true;
  }
  
  if (handled) return;
  
  if (state.action === 'switchView') {
      const el = document.querySelector(`.sidebar .nav-item[onclick*="${state.viewId}"]`);
      switchView(state.viewId, el, true);
  } else if (state.action === 'switchCrawlerTab') {
      let el = null;
      if (state.tabId === 'new-crawl') el = document.querySelectorAll('#view-crawler .inner-nav-item')[0];
      else if (state.tabId === 'running-crawls') el = document.getElementById('nav-running-crawls');
      else if (state.tabId === 'all-crawls') el = document.getElementById('nav-all-crawls');
      switchCrawlerTab(state.tabId, el, true);
  } else if (state.action === 'switchSettingsTab') {
      switchSettingsTab(state.tabName, true);
  } else {
      // Fallback
      const activeView = localStorage.getItem('activeView') || 'view-dashboard';
      const el = document.querySelector(`.sidebar .nav-item[onclick*="${activeView}"]`);
      if(el) switchView(activeView, el, true);
  }
});

async function loadActiveTasks() {
    try {
        const res = await fetch('api/active_tasks.php');
        const data = await res.json();
        if (data.status === 'success') {
            const taskList = document.getElementById('active-tasks-list');
            for (const taskId in data.tasks) {
                const t = data.tasks[taskId];
                if (t.status !== 'running') continue;
                
                if (!activeTasks[taskId]) {
                    activeTasks[taskId] = {
                        name: t.name,
                        logs: [],
                        status: t.status,
                        type: t.type
                    };
                    
                    const taskItem = document.createElement('div');
                    taskItem.id = `item-${taskId}`;
                    taskItem.className = 'task-list-item';
                    
                    let statusColor = 'var(--accent)';
                    let statusText = 'در حال اجرا...';
                    
                    taskItem.innerHTML = `
                      <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div>
                          <div style="font-size: 13px; font-weight: bold; color: white;">${t.name}</div>
                          <div style="font-size: 11px; color: ${statusColor}; margin-top: 5px;" id="status-${taskId}">${statusText}</div>
                        </div>
                        <div class="stop-task-btn" onclick="stopTask(event, '${taskId}')" style="color: #ff4d4f; font-size: 22px; cursor: pointer; padding: 2px; display: flex; align-items: center; justify-content: center;" title="توقف تسک">
                          <i class="ph ph-stop-circle"></i>
                        </div>
                      </div>
                    `;
                    taskItem.style.cssText = 'padding: 12px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; cursor: pointer; transition: 0.3s;';
                    taskItem.onclick = () => { selectTask(taskId); };
                    taskList.appendChild(taskItem);
                    
                    // Select automatically if it's a crawler and no task is selected
                    if (t.type === 'crawler' && (!window.currentSelectedTask || window.currentSelectedTask === null)) {
                        selectTask(taskId);
                    }
                    
                    // Fetch logs once immediately to populate
                    await fetchLogsForTask(taskId);
                    
                    if (t.status === 'running') {
                        startPollingTask(taskId);
                    }
                }
            }
            updateTasksSpinner();
            const hasRunningSender = Object.values(activeTasks).some(t => t.type === 'sender' && t.status === 'running');
            const stopBtn = document.getElementById('btn-stop-sending');
            const clearBtn = document.getElementById('btn-clear-sender');
            if (stopBtn) stopBtn.style.display = hasRunningSender ? 'flex' : 'none';
            if (clearBtn && hasRunningSender) clearBtn.style.display = 'none';
        }
    } catch(e) {}
}

async function fetchLogsForTask(taskId) {
    try {
        const logRes = await fetch(`api/crawler_log.php?task_id=${taskId}`);
        const logData = await logRes.json();
        
        if (logData.status === 'success' && logData.logs) {
            const lines = logData.logs.trim().split('\n');
            let successCount = 0;
            let failCount = 0;
            let totalCount = null;
            
            let formattedLogs = lines.map(line => {
                if (line.includes('[موفق]')) successCount++;
                if (line.includes('[خطا]')) failCount++;
                
                const matchTotal = line.match(/Sending bulk to (\d+) numbers/);
                if (matchTotal) totalCount = matchTotal[1];
                
                if (line.includes('[ERROR]') || line.includes('[خطا]')) return `<div style="color: #ff4d4f;">${line}</div>`;
                if (line.includes('[WARNING]')) return `<div style="color: #fbbf24;">${line}</div>`;
                if (line.includes('[موفق]')) return `<div style="color: #4ade80;">${line}</div>`;
                if (line.includes('[System] Crawling finished') || line.includes('[System] Sending finished') || line.includes('عملیات ارسال به پایان رسید')) return `<div style="color: #00f0ff; font-weight: bold;">${line}</div>`;
                return `<div>${line}</div>`;
            });
            activeTasks[taskId].logs = formattedLogs;
            activeTasks[taskId].rawLogs = logData.logs;
            
            const isSender = activeTasks[taskId].type === 'sender';
            const shouldUpdateUI = isSender || (typeof currentSelectedTask !== 'undefined' && currentSelectedTask === taskId);
            
            if (shouldUpdateUI) {
                const logsBox = document.getElementById(isSender ? 'sender-logs' : 'crawler-logs');
                if (logsBox) {
                    logsBox.innerHTML = formattedLogs.join('');
                    logsBox.scrollTop = logsBox.scrollHeight;
                }
                
                if (isSender) {
                    const elSuccess = document.getElementById('sender-stat-success');
                    const elFail = document.getElementById('sender-stat-fail');
                    const elTotal = document.getElementById('sender-stat-total');
                    if (elSuccess) elSuccess.innerText = successCount;
                    if (elFail) elFail.innerText = failCount;
                    if (elTotal && totalCount !== null) elTotal.innerText = totalCount;
                    updateSenderGUI(taskId, logData.logs);
                } else {
                    updateCrawlerGUI(taskId, logData.logs);
                }
            }
            return logData.logs;
        }
    } catch(e) {}
    return '';
}

function startPollingTask(taskId) {
    const interval = setInterval(async () => {
        if(!activeTasks[taskId] || activeTasks[taskId].status !== 'running') {
            clearInterval(interval);
            return;
        }
        
        const rawLogs = await fetchLogsForTask(taskId);
        
        if (rawLogs.includes('[System] Crawling finished') || rawLogs.includes('[System] Sending finished') || rawLogs.includes('عملیات ارسال به پایان رسید') || rawLogs.includes('متوقف شد')) {
            clearInterval(interval);
            const taskType = activeTasks[taskId].type;
            
            if (taskType === 'sender') {
                const badge = document.getElementById('sender-status-badge');
                if(badge) {
                    badge.innerText = 'پایان یافت';
                    badge.style.color = '#4ade80';
                }
                const stopBtn = document.getElementById('btn-stop-sending');
                const headerStopBtn = document.getElementById('btn-header-stop-sender');
                const clearBtn = document.getElementById('btn-clear-sender');
                const headerClearBtn = document.getElementById('btn-header-clear-sender');
                if (stopBtn) stopBtn.style.display = 'none';
                if (headerStopBtn) headerStopBtn.style.display = 'none';
                if (clearBtn) clearBtn.style.display = 'flex';
                if (headerClearBtn) headerClearBtn.style.display = 'inline-flex';
                updateSenderGUI(taskId, rawLogs);
            } else {
                const clearCrawlerBtn = document.getElementById('btn-header-clear-crawler');
                if (clearCrawlerBtn) clearCrawlerBtn.style.display = 'inline-flex';
                updateCrawlerGUI(taskId, rawLogs);
                loadCompletedCrawls();
            }
            
            // Remove from sidebar list
            const itemEl = document.getElementById(`item-${taskId}`);
            if (itemEl) itemEl.remove();
            
            // Remove from activeTasks so it disappears from counters
            delete activeTasks[taskId];
            updateTasksSpinner();
        } else if (rawLogs.includes('[System] Crawling failed!') || rawLogs.includes('[System] Sending failed!')) {
            clearInterval(interval);
            activeTasks[taskId].status = 'error';
            updateTasksSpinner();
            const statusEl = document.getElementById(`status-${taskId}`);
            if (statusEl) {
                statusEl.innerText = 'خطا در اجرا';
                statusEl.style.color = '#ff4d4f';
            }
            if (activeTasks[taskId].type === 'sender') {
                const badge = document.getElementById('sender-status-badge');
                if(badge) {
                    badge.innerText = 'توقف با خطا';
                    badge.style.color = '#ff4d4f';
                }
                const stopBtn = document.getElementById('btn-stop-sending');
                const headerStopBtn = document.getElementById('btn-header-stop-sender');
                const clearBtn = document.getElementById('btn-clear-sender');
                const headerClearBtn = document.getElementById('btn-header-clear-sender');
                if (stopBtn) stopBtn.style.display = 'none';
                if (headerStopBtn) headerStopBtn.style.display = 'none';
                if (clearBtn) clearBtn.style.display = 'flex';
                if (headerClearBtn) headerClearBtn.style.display = 'inline-flex';
                updateSenderGUI(taskId, rawLogs);
            } else {
                const clearCrawlerBtn = document.getElementById('btn-header-clear-crawler');
                if (clearCrawlerBtn) clearCrawlerBtn.style.display = 'inline-flex';
                updateCrawlerGUI(taskId, rawLogs);
            }
        }
    }, 1000);
}

// ==========================================
// --- Backup & Restore Functions ---
// ==========================================

async function downloadBackup(type, btn) {
  const isFull = (type === 'full');
  const confirmMsg = isFull
    ? "آیا مایل به تهیه و دانلود نسخه پشتیبان کامل از سیستم (شامل دیتابیس، تنظیمات و نشست‌ها) هستید؟"
    : "آیا مایل به دریافت فایل پشتیبان از کلیه آگهی‌ها و داده‌های استخراج‌شده هستید؟";

  const confirmed = await customConfirm(confirmMsg, {
    title: "BACKUP EXPORT",
    type: "backup",
    icon: isFull ? "ph-archive-box" : "ph-database",
    iconColor: isFull ? "var(--accent)" : "#4ade80",
    confirmText: "دانلود فایل پشتیبان",
    confirmClass: isFull ? "glow-btn" : "glow-btn outline green"
  });
  if (!confirmed) return;

  const originalContent = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; font-size: 18px;"></i> در حال دریافت...';
  }
  
  showToast("در حال دانلود", "فایل پشتیبان در حال آماده‌سازی و ارسال به مرورگر است...", "success");

  // Trigger native browser download
  const downloadUrl = `api/backup.php?action=download_${type}`;
  const a = document.createElement('a');
  a.href = downloadUrl;
  a.setAttribute('download', '');
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);

  setTimeout(() => {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = originalContent;
    }
  }, 2500);
}

function onBackupFileSelected(type, input) {
  const file = input.files && input.files[0];
  const isFull = (type === 'full');
  const labelEl = document.getElementById(`label-restore-${isFull ? 'full' : 'db'}`);
  const sublabelEl = document.getElementById(`sublabel-restore-${isFull ? 'full' : 'db'}`);
  const dropzone = document.getElementById(`dropzone-restore-${isFull ? 'full' : 'db'}`);
  
  if (file) {
    const sizeKB = (file.size / 1024).toFixed(1);
    const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
    const displaySize = file.size > 1024 * 1024 ? `${sizeMB} MB` : `${sizeKB} KB`;
    
    if (labelEl) {
      labelEl.innerHTML = `<span style="color: #4ade80; font-weight: bold;">✔ فایل انتخاب شد:</span> ${file.name}`;
    }
    if (sublabelEl) {
      sublabelEl.innerHTML = `حجم فایل: <strong style="color: #fff;">${displaySize}</strong> — جهت تغییر کلیک کنید`;
      sublabelEl.style.color = '#e2e8f0';
    }
    if (dropzone) {
      dropzone.style.borderColor = 'rgba(74, 222, 128, 0.6)';
      dropzone.style.background = 'rgba(74, 222, 128, 0.05)';
    }
  } else {
    resetBackupFileInput(type);
  }
}

function resetBackupFileInput(type) {
  const isFull = (type === 'full');
  const input = document.getElementById(isFull ? 'input-restore-full-file' : 'input-restore-db-file');
  const labelEl = document.getElementById(isFull ? 'label-restore-full' : 'label-restore-db');
  const sublabelEl = document.getElementById(isFull ? 'sublabel-restore-full' : 'sublabel-restore-db');
  const dropzone = document.getElementById(isFull ? 'dropzone-restore-full' : 'dropzone-restore-db');
  
  if (input) input.value = '';
  if (labelEl) {
    labelEl.textContent = isFull ? 'کلیک کنید یا فایل ZIP را اینجا بکشید' : 'کلیک کنید یا فایل JSON / ZIP را اینجا بکشید';
  }
  if (sublabelEl) {
    sublabelEl.textContent = isFull ? 'فایل‌های adhunter_full_backup_*.zip' : 'فایل‌های adhunter_database_backup_*.json';
    sublabelEl.style.color = 'var(--text-muted)';
  }
  if (dropzone) {
    dropzone.style.borderColor = isFull ? 'rgba(0, 240, 255, 0.25)' : 'rgba(74, 222, 128, 0.25)';
    dropzone.style.background = 'rgba(0,0,0,0.3)';
  }
}

async function restoreBackup(type, btn) {
  const isFull = (type === 'full');
  const fileInput = document.getElementById(isFull ? 'input-restore-full-file' : 'input-restore-db-file');
  const file = fileInput ? fileInput.files[0] : null;

  if (!file) {
    alert(isFull ? 'لطفاً ابتدا فایل فشرده بکاپ (.zip) را انتخاب کنید.' : 'لطفاً ابتدا فایل بکاپ بانک اطلاعاتی (.json یا .zip) را انتخاب کنید.');
    return;
  }

  const confirmMsg = isFull 
    ? "آیا از بازگردانی بکاپ کامل اطمینان دارید؟ اطلاعات سیستم و بانک‌های اطلاعاتی بازگردانی خواهند شد."
    : "آیا از بازگردانی این فایل به بانک اطلاعاتی اطمینان دارید؟";

  const confirmed = await customConfirm(confirmMsg, {
    title: "BACKUP RESTORE",
    type: "restore",
    icon: isFull ? "ph-arrows-clockwise" : "ph-cloud-arrow-up",
    iconColor: isFull ? "var(--accent)" : "#4ade80",
    confirmText: "تایید و بازگردانی",
    confirmClass: isFull ? "glow-btn" : "glow-btn outline green"
  });
  if (!confirmed) return;

  const originalContent = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; font-size: 18px;"></i> در حال بازگردانی...';
  }

  const formData = new FormData();
  formData.append('backup_file', file);

  if (isFull) {
    const cleanBefore = document.getElementById('chk-restore-full-clean')?.checked ? '1' : '0';
    const restoreConfigs = document.getElementById('chk-restore-full-configs')?.checked ? '1' : '0';
    formData.append('clean_before', cleanBefore);
    formData.append('restore_configs', restoreConfigs);
  } else {
    const cleanBefore = document.getElementById('chk-restore-db-clean')?.checked ? '1' : '0';
    formData.append('clean_before', cleanBefore);
  }

  try {
    const response = await fetch(`api/backup.php?action=restore_${type}`, {
      method: 'POST',
      body: formData
    });

    const res = await response.json();
    if (res.status === 'success') {
      showToast("بازگردانی موفق", res.message || "اطلاعات با موفقیت بازگردانی شد.", "success");
      
      let msg = res.message || "عملیات بازگردانی با موفقیت انجام شد.";
      if (res.crawls_count !== undefined) {
        msg += `\n\nتعداد ${res.crawls_count} بانک اطلاعاتی (${res.items_count || 0} رکورد) با موفقیت بازیابی شدند.`;
      } else if (res.stats) {
        if (res.stats.crawls_restored !== undefined) {
          msg += `\n• بانک‌های اطلاعاتی بازیابی‌شده: ${res.stats.crawls_restored}`;
        }
        if (res.stats.configs_restored !== undefined) {
          msg += `\n• فایل‌های پیکربندی و نشست: ${res.stats.configs_restored}`;
        }
      }
      alert(msg);
      resetBackupFileInput(type);

      // Refresh database crawls view if active
      if (typeof loadDatabaseCrawls === 'function') {
        loadDatabaseCrawls();
      }
    } else {
      alert("خطا در بازگردانی بکاپ: " + (res.message || "خطای نامشخص از سرور"));
    }
  } catch (err) {
    alert("خطا در برقراری ارتباط با سرور: " + err.message);
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = originalContent;
    }
  }
}

// Drag & drop support for backup dropzones
function initBackupDropzones() {
  ['full', 'db'].forEach(key => {
    const dropzone = document.getElementById(`dropzone-restore-${key}`);
    const input = document.getElementById(`input-restore-${key === 'full' ? 'full' : 'db'}-file`);
    if (!dropzone || !input || dropzone._dragInitDone) return;
    dropzone._dragInitDone = true;

    ['dragenter', 'dragover'].forEach(eventName => {
      dropzone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropzone.style.borderColor = 'var(--accent)';
        dropzone.style.background = 'rgba(0, 240, 255, 0.08)';
      }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
      dropzone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropzone.style.borderColor = '';
        dropzone.style.background = 'rgba(0, 0, 0, 0.3)';
      }, false);
    });

    dropzone.addEventListener('drop', (e) => {
      const dt = e.dataTransfer;
      const files = dt.files;
      if (files && files.length) {
        input.files = files;
        onBackupFileSelected(key === 'full' ? 'full' : 'database', input);
      }
    }, false);
  });
}

// ==========================================
// --- Proxy Settings Management ---
// ==========================================

function escapeProxyHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

async function loadProxySettingsUI() {
  const badge = document.getElementById('proxy-status-badge');
  const enableSwitch = document.getElementById('proxy-enable-switch');
  const typeSelect = document.getElementById('proxy-type');
  const hostInput = document.getElementById('proxy-host');
  const portInput = document.getElementById('proxy-port');
  const userInput = document.getElementById('proxy-username');
  const passInput = document.getElementById('proxy-password');
  const resBox = document.getElementById('proxy-test-result');

  if (resBox) resBox.style.display = 'none';

  try {
    const res = await fetch('api/settings.php?action=get_proxy_settings');
    const data = await res.json();
    const isSuccess = data.success === true || data.status === 'success';
    const p = data.proxy || data.data;
    if (isSuccess && p) {
      if (enableSwitch) enableSwitch.checked = !!p.enabled;
      if (typeSelect) typeSelect.value = p.type || 'socks5';
      if (hostInput) hostInput.value = p.host || '127.0.0.1';
      if (portInput) portInput.value = p.port || 1080;
      if (userInput) userInput.value = p.username || '';
      if (passInput) passInput.value = p.password || '';

      toggleProxyForm(!!p.enabled);

      if (badge) {
        if (p.enabled) {
          badge.innerHTML = `<span style="color: #22c55e; display: inline-flex; align-items: center; gap: 4px;"><i class="ph ph-check-circle-fill"></i> فعال (<span style="direction: ltr; font-family: Arial, sans-serif !important; display: inline-block;">${escapeProxyHtml(p.type.toUpperCase())}://${escapeProxyHtml(p.host)}:${escapeProxyHtml(p.port.toString())}</span>)</span>`;
        } else {
          badge.innerHTML = `<span style="color: #94a3b8; display: inline-flex; align-items: center; gap: 4px;"><i class="ph ph-prohibit"></i> غیرفعال (ترافیک مستقیم بدون پروکسی)</span>`;
        }
      }
    }
  } catch (err) {
    console.error('Error loading proxy settings:', err);
    if (badge) {
      badge.innerHTML = `<span style="color: #ef4444;"><i class="ph ph-warning-circle"></i> خطا در دریافت تنظیمات پروکسی</span>`;
    }
  }
}

function toggleProxyForm(enabled) {
  const formBody = document.getElementById('proxy-form-body');
  if (formBody) {
    formBody.style.transition = 'opacity 0.25s ease';
    formBody.style.opacity = enabled ? '1' : '0.7';
  }
  const badge = document.getElementById('proxy-status-badge');
  if (badge) {
    const type = document.getElementById('proxy-type')?.value || 'socks5';
    const host = document.getElementById('proxy-host')?.value || '127.0.0.1';
    const port = document.getElementById('proxy-port')?.value || '1080';
    if (enabled) {
      badge.innerHTML = `<span style="color: #22c55e; display: inline-flex; align-items: center; gap: 4px;"><i class="ph ph-check-circle-fill"></i> فعال (<span style="direction: ltr; font-family: Arial, sans-serif !important; display: inline-block;">${escapeProxyHtml(type.toUpperCase())}://${escapeProxyHtml(host)}:${escapeProxyHtml(port)}</span>)</span>`;
    } else {
      badge.innerHTML = `<span style="color: #94a3b8; display: inline-flex; align-items: center; gap: 4px;"><i class="ph ph-prohibit"></i> غیرفعال (ترافیک مستقیم بدون پروکسی)</span>`;
    }
  }
}

async function saveProxySettingsUI(btn) {
  const enableSwitch = document.getElementById('proxy-enable-switch');
  const typeSelect = document.getElementById('proxy-type');
  const hostInput = document.getElementById('proxy-host');
  const portInput = document.getElementById('proxy-port');
  const userInput = document.getElementById('proxy-username');
  const passInput = document.getElementById('proxy-password');

  const hostVal = hostInput ? hostInput.value.trim() : '127.0.0.1';
  const portVal = portInput ? parseInt(portInput.value, 10) : 1080;

  if (!hostVal) {
    showToast('خطای ورودی', 'لطفاً آدرس یا آی‌پی سرور پروکسی را وارد نمایید.', 'error');
    if (hostInput) hostInput.focus();
    return;
  }

  if (isNaN(portVal) || portVal < 1 || portVal > 65535) {
    showToast('خطای ورودی', 'پورت پروکسی باید عددی بین 1 تا 65535 باشد.', 'error');
    if (portInput) portInput.focus();
    return;
  }

  // If user entered a host and clicks save, ensure enableSwitch is checked if it was off
  if (hostVal && enableSwitch && !enableSwitch.checked) {
    enableSwitch.checked = true;
    toggleProxyForm(true);
  }

  const payload = {
    enabled: enableSwitch ? !!enableSwitch.checked : true,
    type: typeSelect ? typeSelect.value : 'socks5',
    host: hostVal,
    port: portVal,
    username: userInput ? userInput.value.trim() : '',
    password: passInput ? passInput.value : '',
    remote_dns: true
  };

  const originalContent = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="ph ph-spinner-gap spin"></i> در حال ذخیره و اعمال...';
  }

  try {
    const res = await fetch('api/settings.php?action=save_proxy_settings', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    const isSuccess = data.success === true || data.status === 'success';

    if (isSuccess) {
      showToast('ذخیره موفق', data.message || 'تنظیمات پروکسی با موفقیت ذخیره و روی واتساپ اعمال شد.', 'success');
      await loadProxySettingsUI();
    } else {
      showToast('خطا در ذخیره', data.error || data.message || 'ذخیره تنظیمات با شکست مواجه شد.', 'error');
    }
  } catch (err) {
    console.error('Error saving proxy settings:', err);
    showToast('خطای ارتباط', 'عدم برقراری ارتباط با سرور: ' + err.message, 'error');
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = originalContent;
    }
  }
}

async function testProxyConnectionUI(btn) {
  const typeSelect = document.getElementById('proxy-type');
  const hostInput = document.getElementById('proxy-host');
  const portInput = document.getElementById('proxy-port');
  const userInput = document.getElementById('proxy-username');
  const passInput = document.getElementById('proxy-password');
  const resBox = document.getElementById('proxy-test-result');

  const hostVal = hostInput ? hostInput.value.trim() : '127.0.0.1';
  const portVal = portInput ? parseInt(portInput.value, 10) : 1080;

  if (!hostVal) {
    showToast('خطای ورودی', 'لطفاً آدرس یا آی‌پی سرور پروکسی را وارد نمایید.', 'error');
    return;
  }

  const payload = {
    type: typeSelect ? typeSelect.value : 'socks5',
    host: hostVal,
    port: portVal,
    username: userInput ? userInput.value.trim() : '',
    password: passInput ? passInput.value : ''
  };

  if (resBox) {
    resBox.style.display = 'block';
    resBox.style.background = 'rgba(0, 240, 255, 0.08)';
    resBox.style.border = '1px solid rgba(0, 240, 255, 0.25)';
    resBox.style.color = '#00f0ff';
    resBox.innerHTML = '<div style="display: flex; align-items: center; gap: 8px;"><i class="ph ph-spinner-gap spin" style="font-size: 16px;"></i> در حال بررسی اتصال به پروکسی...</div>';
  }

  const originalContent = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="ph ph-spinner-gap spin"></i> در حال تست...';
  }

  try {
    const res = await fetch('api/settings.php?action=test_proxy', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    const isSuccess = data.success === true || data.status === 'success';

    if (resBox) {
      if (isSuccess) {
        resBox.style.background = 'rgba(34, 197, 94, 0.12)';
        resBox.style.border = '1px solid rgba(34, 197, 94, 0.35)';
        resBox.style.color = '#4ade80';
        const lat = data.latency_ms !== undefined ? data.latency_ms : data.latency;
        const latencyText = lat !== undefined ? `${lat} ms` : '';
        resBox.innerHTML = `
          <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
            <div style="display: flex; align-items: center; gap: 8px;">
              <i class="ph ph-check-circle-fill" style="font-size: 18px; color: #22c55e;"></i>
              <span>${escapeProxyHtml(data.message || 'اتصال موفق')}</span>
            </div>
            ${latencyText ? `<span style="direction: ltr; font-family: Arial, sans-serif !important; background: rgba(0,0,0,0.35); padding: 2px 10px; border-radius: 6px; font-weight: bold; border: 1px solid rgba(34,197,94,0.3); font-size: 11.5px;">${escapeProxyHtml(latencyText)}</span>` : ''}
          </div>`;
        showToast('تست موفق پروکسی', `اتصال برقرار شد${latencyText ? ` (${latencyText})` : ''}`, 'success');
      } else {
        resBox.style.background = 'rgba(239, 68, 68, 0.12)';
        resBox.style.border = '1px solid rgba(239, 68, 68, 0.35)';
        resBox.style.color = '#f87171';
        const errDetail = data.error || data.message || 'پروکسی پاسخگو نیست. لطفاً آدرس و پورت را بررسی کنید.';
        resBox.innerHTML = `
          <div style="display: flex; align-items: flex-start; gap: 8px;">
            <i class="ph ph-warning-circle-fill" style="font-size: 18px; color: #ef4444; flex-shrink: 0; margin-top: 1px;"></i>
            <div>
              <strong>خطا در برقراری ارتباط با پروکسی:</strong>
              <div style="margin-top: 4px; font-size: 12px; line-height: 1.5; opacity: 0.9;">${escapeProxyHtml(errDetail)}</div>
            </div>
          </div>`;
        showToast('خطای تست پروکسی', errDetail, 'error');
      }
    }
  } catch (err) {
    console.error('Error testing proxy:', err);
    if (resBox) {
      resBox.style.background = 'rgba(239, 68, 68, 0.12)';
      resBox.style.border = '1px solid rgba(239, 68, 68, 0.35)';
      resBox.style.color = '#f87171';
      resBox.innerHTML = `
        <div style="display: flex; align-items: center; gap: 8px;">
          <i class="ph ph-warning-circle-fill" style="font-size: 18px; color: #ef4444;"></i>
          <span>خطای شبکه در فراخوانی ای‌پی‌آی سرور: ${escapeProxyHtml(err.message)}</span>
        </div>`;
    }
    showToast('خطای ارتباط', err.message, 'error');
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = originalContent;
    }
  }
}
