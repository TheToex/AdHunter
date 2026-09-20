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
  statusEl.innerText = 'Connecting to Crawler...';
  try {
    const res = await fetch('http://localhost:8001/api/crawl/start', { method: 'POST' });
    const data = await res.json();
    statusEl.innerText = '✅ ' + data.message;
    statusEl.style.color = '#00f0ff';
  } catch (e) {
    statusEl.innerText = '❌ Error: Crawler not reachable';
    statusEl.style.color = '#ff4d4f';
  }
}

async function startSender() {
  const statusEl = document.getElementById('status-msg');
  statusEl.innerText = 'Connecting to Sender...';
  try {
    const res = await fetch('http://localhost:8002/api/send/rubika', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ phone_number: "09120000000", message: "Test message" })
    });
    const data = await res.json();
    statusEl.innerText = '✅ ' + data.message;
    statusEl.style.color = '#00f0ff';
  } catch (e) {
    statusEl.innerText = '❌ Error: Sender not reachable';
    statusEl.style.color = '#ff4d4f';
  }
}

