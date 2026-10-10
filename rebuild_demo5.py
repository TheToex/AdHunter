import base64
import os
import re

def to_base64(filepath):
    if not os.path.exists(filepath):
        return ""
    mime_type = "image/png"
    if filepath.endswith(".svg"):
        mime_type = "image/svg+xml"
    elif filepath.endswith(".ico"):
        mime_type = "image/x-icon"
    with open(filepath, "rb") as f:
        return f"data:{mime_type};base64," + base64.b64encode(f.read()).decode('utf-8')

with open("web_panel/dashboard/index.php", "r", encoding="utf-8") as f:
    html = f.read()

html = re.sub(r'<\?php.*?\?>', '', html, flags=re.DOTALL)
html = html.replace('<link href="assets/vendor/css/phosphor-regular.css" rel="stylesheet"/>', '<script src="https://unpkg.com/@phosphor-icons/web"></script>')
html = html.replace('<link href="assets/vendor/css/phosphor-fill.css" rel="stylesheet"/>', '')
html = html.replace('<script src="assets/vendor/js/apexcharts.min.js"></script>', '<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>')

for img in ["assets/logo.svg", "assets/images/bale_logo.png", "assets/images/divar_logo.ico", "assets/images/rubika_logo.png", "assets/images/whatsapp_logo.svg"]:
    b64 = to_base64(f"web_panel/dashboard/{img}")
    html = html.replace(img, b64)

with open("web_panel/dashboard/assets/style.css", "r", encoding="utf-8") as f:
    css = f.read()

match = re.search(r'<link href="assets/style\.css.*?" rel="stylesheet"/>', html)
if match:
    html = html[:match.start()] + f"<style>\n{css}\n</style>" + html[match.end():]

with open("web_panel/dashboard/assets/script.js", "r", encoding="utf-8") as f:
    js = f.read()

js = re.sub(r'// \d+\. .*?\nnew ApexCharts\(document\.querySelector\("#chart\d+"\).*?\}\)\.render\(\);', '', js, flags=re.DOTALL)

interceptor = """
function showDemoAlert() {
    const modal = document.getElementById('custom-alert-modal');
    const msgBox = document.getElementById('custom-alert-msg');
    if(!modal) {
        const alertHtml = `<div id="custom-alert-modal" style="display: flex; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(5, 5, 16, 0.85); backdrop-filter: blur(10px); z-index: 9999; align-items: center; justify-content: center;">
            <div style="background: linear-gradient(145deg, rgba(20, 25, 40, 0.9), rgba(10, 15, 25, 0.9)); border: 1px solid rgba(0, 240, 255, 0.2); border-radius: 20px; width: 90%; max-width: 380px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5), 0 0 30px rgba(0, 240, 255, 0.1), inset 0 0 20px rgba(0, 240, 255, 0.02); overflow: hidden; animation: alertPop 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
            <div style="direction: ltr; background: rgba(0, 0, 0, 0.3); padding: 12px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); display: flex; align-items: center; gap: 10px;">
            <i class="ph ph-shield-check" style="color: var(--accent); font-size: 18px;"></i>
            <h3 class="noselect" style="margin: 0; color: #fff; font-size: 13px; font-family: 'Courier New', Courier, monospace; letter-spacing: 1px; font-weight: bold;">SIMORIX ADHUNTER</h3>
            </div>
            <div id="custom-alert-msg" style="padding: 40px 25px; color: #e2e8f0; font-size: 15px; line-height: 1.8; text-align: center; direction: rtl;">
                <div style="display:flex;flex-direction:column;align-items:center;gap:15px;">
                    <i class="ph ph-shopping-cart" style="font-size:48px;color:#00f0ff;"></i>
                    <span style="font-size:16px;font-weight:bold;">لطفا نسخه کامل را خریداری کنید</span>
                </div>
            </div>
            <div style="padding: 0 20px 20px 20px;">
            <button class="glow-btn" onclick="document.getElementById('custom-alert-modal').style.display='none'" style="width: 100%; padding: 14px; border-radius: 12px; font-size: 15px; font-weight: bold; display: flex; justify-content: center; align-items: center; gap: 8px;">متوجه شدم</button>
            </div>
            </div></div>`;
        document.body.insertAdjacentHTML('beforeend', alertHtml);
    } else {
        msgBox.innerHTML = '<div style="display:flex;flex-direction:column;align-items:center;gap:15px;"><i class="ph ph-shopping-cart" style="font-size:48px;color:#00f0ff;"></i><span style="font-size:16px;font-weight:bold;">لطفا نسخه کامل را خریداری کنید</span></div>';
        modal.style.display = 'flex';
    }
}

document.addEventListener('click', function(e) {
    const btn = e.target.closest('button') || e.target.closest('a');
    if(btn) {
        const text = btn.innerText || '';
        const onclick = btn.getAttribute('onclick') || '';
        if(onclick.includes('startDivarCrawler') || onclick.includes('startRubikaCrawler') || onclick.includes('startBaleCrawler') || onclick.includes('sendMessage') || onclick.includes('startSender') || onclick.includes('createSession') || onclick.includes('save') || onclick.includes('delete') || text.includes('حذف') || text.includes('ذخیره') || text.includes('شروع') || text.includes('ارسال') || text.includes('فایل') || btn.getAttribute('href')?.includes('api')) {
            if(!onclick.includes('switchView') && !onclick.includes('close') && !text.includes('بروزرسانی') && !onclick.includes('document.getElementById')) {
                e.preventDefault();
                e.stopPropagation();
                showDemoAlert();
            }
        }
    }
}, true);

const originalFetch = window.fetch;
window.fetch = async function(url) {
    // If asking for preview download, return empty array to simulate empty CSV
    if (url && url.includes('action=download')) {
        return {
            json: async () => ([{ "id": 1, "عنوان": "آپارتمان ۸۰ متری", "قیمت": "۵ میلیارد" }, { "id": 2, "عنوان": "پراید مدل ۹۸", "قیمت": "۲۵۰ میلیون" }]),
            text: async () => ''
        };
    }
    return {
        json: async () => ({ status: 'success', data: [] }),
        text: async () => ''
    };
};
"""

js_safe = f"<script>\n{interceptor}\n\n{js}\n</script>"

match = re.search(r'<script src="assets/script\.js.*?"\s*>\s*</script>', html)
if match:
    html = html[:match.start()] + js_safe + html[match.end():]

if not os.path.exists("demo"):
    os.makedirs("demo")
with open("demo/index.html", "w", encoding="utf-8") as f:
    f.write(html)
