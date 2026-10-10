const data = [{"source": "divar", "post_id": "QaVnSyYy", "title": "خریدار لب تاب\/ و فروش لب تاب سراسر مشهد", "price": "۳۰,۰۰۰,۰۰۰ تومان", "city": "در احمدآباد", "city_name": "کرج", "phone": "Hidden\/None", "url": "https:\/\/divar.ir\/v\/QaVnSyYy", "image_url": "https:\/\/s100.divarcdn.com\/static\/photo\/neda\/webp_thumbnail\/uLe29E4iWDqxP_jKpwk-aQ\/58f00140-5f49-4345-8509-d1"}];

let html = '<table style="width: 100%; border-collapse: collapse; text-align: right; color: white; font-size: 13px;">';
const headers = Object.keys(data[0]);
html += '<thead style="background: rgba(255,255,255,0.05); position: sticky; top: 0; z-index: 1;"><tr>';
headers.forEach(h => { html += `<th>${h}</th>`; });
html += '</tr></thead><tbody>';

const limit = Math.min(data.length, 50);
for (let i = 0; i < limit; i++) {
    html += '<tr>';
    headers.forEach(h => {
        let val = data[i][h];
        if (val === null || val === undefined) val = '';
        val = String(val).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        if(val.length > 100) val = val.substring(0, 100) + '...';
        html += `<td>${val}</td>`;
    });
    html += '</tr>';
}
html += '</tbody></table>';
console.log(html);
