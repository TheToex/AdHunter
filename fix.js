        let html = '<table style="width: 100%; border-collapse: collapse; text-align: right; color: white; font-size: 13px;">';
        
        // Filter out useless columns like 'raw'
        const headers = Object.keys(data[0]).filter(h => h !== 'raw');
        
        html += '<thead style="background: rgba(255,255,255,0.05); position: sticky; top: 0; z-index: 1;"><tr>';
        headers.forEach(h => {
            html += `<th style="padding: 12px 15px; border-bottom: 1px solid rgba(255,255,255,0.1); white-space: nowrap; color: var(--accent);">${h}</th>`;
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
