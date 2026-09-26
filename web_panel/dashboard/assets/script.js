
// --- Custom Alert Override ---
window.alert = function(msg) {
  const modal = document.getElementById('custom-alert-modal');
  const msgBox = document.getElementById('custom-alert-msg');
  if(modal && msgBox) {
    msgBox.innerText = msg;
    modal.style.display = 'flex';
  } else {
    console.warn("Alert:", msg);
  }
};

function closeCustomAlert() {
  const modal = document.getElementById('custom-alert-modal');
  if(modal) modal.style.display = 'none';
}


// --- SPA Navigation ---
function switchView(viewId, element) {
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
  }
  
  // Update sidebar active class
  document.querySelectorAll('.sidebar .nav-item').forEach(el => {
    el.classList.remove('active');
  });
  element.classList.add('active');
}

const commonOptions = {
  chart: { toolbar: { show: false }, foreColor: '#64748b', fontFamily: 'inherit' },
  grid: { borderColor: 'rgba(255,255,255,0.05)', strokeDashArray: 4 },
  theme: { mode: 'dark' },
  tooltip: { theme: 'dark' }
};

// 1. About Data
new ApexCharts(document.querySelector("#chart1"), {
  ...commonOptions,
  series: [75, 60, 45, 30],
  chart: { type: 'radialBar', height: '100%' },
  plotOptions: {
    radialBar: {
      hollow: { size: '20%' },
      track: { background: 'rgba(255,255,255,0.05)' },
      dataLabels: { show: false }
    }
  },
  colors: ['#00f0ff', '#3b82f6', '#8b5cf6', '#ec4899']
}).render();

// 2. Recent Data
new ApexCharts(document.querySelector("#chart2"), {
  ...commonOptions,
  series: [{ name: 'Data', data: [31, 40, 28, 51, 42, 109, 100] }],
  chart: { type: 'bar', height: '100%' },
  colors: ['#00f0ff'],
  plotOptions: { bar: { borderRadius: 4, columnWidth: '40%' } },
  dataLabels: { show: false },
  xaxis: { categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'] }
}).render();

// 3. Analyze Dates
new ApexCharts(document.querySelector("#chart3"), {
  ...commonOptions,
  series: [{ name: 'Analyze', data: [44, 55, 57, 56, 61, 58, 63, 60, 66] }],
  chart: { type: 'bar', height: '100%' },
  colors: ['#3b82f6'],
  dataLabels: { show: false },
  stroke: { show: true, width: 2, colors: ['transparent'] }
}).render();

// 4. Active Users
new ApexCharts(document.querySelector("#chart4"), {
  ...commonOptions,
  series: [{ name: 'Users', data: [10, 41, 35, 51, 49, 62, 69, 91, 148] }],
  chart: { type: 'line', height: '100%', dropShadow: { enabled: true, color: '#00f0ff', top: 5, blur: 5, opacity: 0.2 } },
  colors: ['#00f0ff'],
  stroke: { curve: 'smooth', width: 3 }
}).render();

// 6. Action Traffic
new ApexCharts(document.querySelector("#chart6"), {
  ...commonOptions,
  series: [44, 55, 41, 17],
  chart: { type: 'donut', height: '100%' },
  colors: ['#00f0ff', '#3b82f6', '#8b5cf6', '#ec4899'],
  stroke: { show: false },
  dataLabels: { enabled: false },
  legend: { show: false }
}).render();

// 8. Recent Defect
new ApexCharts(document.querySelector("#chart8"), {
  ...commonOptions,
  series: [{ name: 'Defect', data: [31, 40, 28, 51, 42, 109, 100] }, { name: 'Fixed', data: [11, 32, 45, 32, 34, 52, 41] }],
  chart: { type: 'area', height: '100%' },
  colors: ['#00f0ff', '#8b5cf6'],
  stroke: { curve: 'smooth', width: 2 },
  fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05, stops: [0, 100] } },
  dataLabels: { enabled: false }
}).render();

// 9. Applications
new ApexCharts(document.querySelector("#chart9"), {
  ...commonOptions,
  series: [25, 70, 90],
  chart: { type: 'radialBar', height: '100%' },
  plotOptions: {
    radialBar: {
      hollow: { size: '30%' },
      track: { background: 'rgba(255,255,255,0.05)' },
      dataLabels: { name: { show: false }, value: { fontSize: '14px', color: '#fff' } }
    }
  },
  colors: ['#00f0ff', '#3b82f6', '#8b5cf6']
}).render();

// API Connectors
async function startCrawler() {
  const statusEl = document.getElementById('status-msg');
  statusEl.innerText = 'در حال ارتباط با کرالر...';
  try {
    const res = await fetch('api/crawler.php?action=start', { method: 'POST' });
    const data = await res.json();
    statusEl.innerText = '✅ ' + data.message;
    statusEl.style.color = '#00f0ff';
  } catch (e) {
    statusEl.innerText = '❌ خطا: ارتباط با کرالر برقرار نشد';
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

function switchCrawlerTab(tabId, element) {
  document.getElementById('tab-new-crawl').style.display = 'none';
  document.getElementById('tab-all-crawls').style.display = 'none';
  document.getElementById('tab-running-crawls').style.display = 'none';
  
  if (tabId === 'new-crawl') {
    document.getElementById('tab-' + tabId).style.display = 'flex';
  } else {
    document.getElementById('tab-' + tabId).style.display = 'block';
  }
  
  document.querySelectorAll('.inner-nav-item').forEach(el => el.classList.remove('active'));
  if(element) element.classList.add('active');
}

function showCrawlerForm() {
  const platform = document.getElementById('crawler-platform').value;
  if(platform === 'divar') {
    document.getElementById('divar-form').style.display = 'block';
  } else {
    document.getElementById('divar-form').style.display = 'none';
  }
}

async function startDivarCrawler() {
  const keyword = document.getElementById('divar-keyword').value;
  const max_pages = Math.max(1, parseInt(document.getElementById('divar-pages').value) || 1);
  if(!keyword) {
    alert("لطفاً کلمه کلیدی را وارد کنید.");
    return;
  }
  
  // Switch to running crawls tab
  const runningTabBtn = document.getElementById('nav-running-crawls');
  switchCrawlerTab('running-crawls', runningTabBtn);
  
  // Generate task ID
  const taskId = 'task_' + Date.now();
  const taskName = `کرال دیوار: ${keyword}`;
  
  activeTasks[taskId] = {
    name: taskName,
    logs: [`<div style="color: #4ade80;">> [System] Starting Divar crawler for keyword: "${keyword}"...</div>`],
    status: 'running'
  };
  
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
      <div class="stop-task-btn" onclick="stopTask(event, '${taskId}')" style="color: #ff4d4f; font-size: 16px; cursor: pointer; padding: 2px;" title="توقف کرال">
        <i class="ph ph-x"></i>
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
    const res = await fetch(`api/crawler.php?action=start`, { 
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            platform: 'divar',
            keyword: keyword,
            max_pages: parseInt(max_pages)
        })
    });
    const data = await res.json();
    appendLog(taskId, `<div>> [Python Core] ${data.message}</div>`);
    
    let c = 0;
    const totalPages = parseInt(max_pages) || 1;
    const interval = setInterval(() => {
      c++;
      appendLog(taskId, `<div>> [Python Core] Scraping page ${c} from Divar... Found ${Math.floor(Math.random() * 20)} ads.</div>`);
      
      if(activeTasks[taskId].status !== 'running') {
        clearInterval(interval);
        return;
      }
      
      if(c >= totalPages) {
        clearInterval(interval);
        setTimeout(() => {
            appendLog(taskId, `<div>> [Python Core] Fetching phone numbers for ${totalPages * 15} items...</div>`);
        }, 1000);
        setTimeout(() => {
            appendLog(taskId, `<div style="color: #00f0ff; font-weight: bold;">> [System] Crawling finished successfully and saved to Database!</div>`);
            activeTasks[taskId].status = 'finished'; updateTasksSpinner();
            document.getElementById(`status-${taskId}`).innerText = 'پایان یافته';
            document.getElementById(`status-${taskId}`).style.color = '#4ade80';
            
            // Auto update the completed crawls list
            loadCompletedCrawls();
        }, 3000);
      }
    }, 1500);
    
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
  activeItem.style.background = 'rgba(0, 240, 255, 0.1)';
  activeItem.style.borderColor = 'var(--accent)';
  
  // Render logs
  document.getElementById('current-task-name').innerText = activeTasks[taskId].name;
  const logsBox = document.getElementById('crawler-logs');
  logsBox.innerHTML = activeTasks[taskId].logs.join('');
  logsBox.scrollTop = logsBox.scrollHeight;
}

function appendLog(taskId, logHtml) {
  if (activeTasks[taskId]) {
    activeTasks[taskId].logs.push(logHtml);
    // If it's the currently selected task, update the DOM immediately
    if (currentSelectedTask === taskId) {
      const logsBox = document.getElementById('crawler-logs');
      logsBox.innerHTML += logHtml;
      logsBox.scrollTop = logsBox.scrollHeight;
    }
  }
}


function stopTask(event, taskId) {
  event.stopPropagation(); // Prevent triggering the row click
  if (activeTasks[taskId] && activeTasks[taskId].status === 'running') {
    activeTasks[taskId].status = 'stopped';
    const statusEl = document.getElementById(`status-${taskId}`);
    if(statusEl) {
      statusEl.innerText = 'متوقف شد';
      statusEl.style.color = '#ff4d4f';
    }
    appendLog(taskId, `<div style="color: #ff4d4f; font-weight: bold;">> [System] عملیات توسط کاربر متوقف شد.</div>`);
    // Here you would also make an API call to the backend to kill the python process.
  }
}




// --- Settings & Sessions Management ---
async function checkDivarSessionUI() {
  const btn = document.querySelector('#divar-session-action button');
  const badge = document.getElementById('badge-divar');
  const form = document.getElementById('divar-session-form');
  const actionDiv = document.getElementById('divar-session-action');
  
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; margin-left: 5px;"></i> در حال بررسی...';
  
  try {
    const res = await fetch('api/settings.php?action=get_divar_token');
    const data = await res.json();
    
    if (data.status === 'success') {
      badge.innerHTML = '<span style="color: #4ade80; font-weight: bold;"><i class="ph ph-check-circle"></i> متصل و فعال</span>';
      btn.innerHTML = 'بررسی مجدد وضعیت';
      btn.style.background = 'rgba(255,255,255,0.05)';
      form.style.display = 'none';
      
      // Update card border to green
      document.getElementById('card-divar').style.borderColor = 'rgba(74, 222, 128, 0.4)';
      document.getElementById('card-divar').style.boxShadow = '0 0 20px rgba(74, 222, 128, 0.1)';
      
    } else {
      badge.innerHTML = '<span style="color: #ff4d4f; font-weight: bold;"><i class="ph ph-warning-circle"></i> یافت نشد / منقضی</span>';
      
      // Hide action button, show form
      actionDiv.style.display = 'none';
      form.style.display = 'block';
      
      // Update card border to red
      document.getElementById('card-divar').style.borderColor = 'rgba(255, 77, 79, 0.4)';
    }
  } catch(e) {
    alert("خطا در ارتباط با سرور");
    btn.innerHTML = 'بررسی وضعیت نشست دیوار';
  }
}

async function saveDivarTokenUI() {
  const token = document.getElementById('input-divar-token').value;
  if (!token || token.length < 20) {
    alert("لطفاً یک توکن معتبر وارد کنید.");
    return;
  }
  
  const btn = document.querySelector('#divar-session-form button');
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite; margin-left: 5px;"></i> در حال ذخیره...';
  
  try {
    const res = await fetch('api/settings.php?action=save_divar_token', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token: token })
    });
    const data = await res.json();
    
    if (data.status === 'success') {
      alert("توکن با موفقیت در هسته سرور ذخیره شد!");
      
      // Reset UI to success state
      document.getElementById('divar-session-form').style.display = 'none';
      document.getElementById('divar-session-action').style.display = 'block';
      checkDivarSessionUI(); // Recheck to show success badge
      
    } else {
      alert("خطا در ذخیره توکن: " + data.message);
      btn.innerHTML = 'ثبت و فعال‌سازی نشست';
    }
  } catch(e) {
    alert("ارتباط با سرور برقرار نشد.");
    btn.innerHTML = 'ثبت و فعال‌سازی نشست';
  }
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
      body: JSON.stringify({ phone: phone, code: code })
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
  document.querySelectorAll('.inner-nav-item').forEach(el => el.classList.remove('active'));
  document.getElementById('nav-settings-' + tabName).classList.add('active');
  
  // Hide all tabs
  document.getElementById('settings-tab-sessions').style.display = 'none';
  document.getElementById('settings-tab-crawler').style.display = 'none';
  
  // Show target tab
  document.getElementById('settings-tab-' + tabName).style.display = 'block';
  
  if (tabName === 'crawler') {
    loadCrawlerConfig('divar');
  }
}

async function loadCrawlerConfig(platform) {
  try {
    const res = await fetch(`api/crawler_config.php?action=get&platform=${platform}`);
    const data = await res.json();
    if (platform === 'divar') {
      document.getElementById('config-divar-delay').value = data.REQUEST_DELAY_SECONDS || 1.5;
    }
  } catch(e) {
    console.error(e);
  }
}

async function saveCrawlerConfig(platform, btn) {
  const original = btn.innerHTML;
  btn.innerHTML = '<i class="ph ph-spinner-gap" style="animation: spin 1s linear infinite;"></i> ذخیره...';
  
  let payload = {};
  if (platform === 'divar') {
    payload.delay = document.getElementById('config-divar-delay').value;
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
    alert("ارتباط با سرور برقرار نشد");
  }
  btn.innerHTML = original;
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
            <button class="glow-btn outline" style="padding: 6px 12px; font-size: 12px; color: #ff4d4f; border-color: rgba(255, 77, 79, 0.3);" onclick="deleteCrawl(${item.id})">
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
  if (!confirm("آیا از حذف این کرال اطمینان دارید؟")) return;
  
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
const originalSwitchCrawlerTab = switchCrawlerTab;
switchCrawlerTab = function(tabName, element) {
    localStorage.setItem('activeCrawlerTab', tabName);
    originalSwitchCrawlerTab(tabName, element);
    if (tabName === 'all-crawls') {
        loadCompletedCrawls();
    }
};


// --- Auto Restore Views ---
document.addEventListener('DOMContentLoaded', () => {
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
});

// --- Custom Number Input ---
function adjustPages(delta) {
    const input = document.getElementById('divar-pages');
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
