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
