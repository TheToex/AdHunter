import re

with open('web_panel/dashboard/assets/script.js', 'r', encoding='utf-8') as f:
    js = f.read()

bale_pattern = r'let baleTransactionHash = \'\';\n\nasync function checkBaleSessionUI\(\).*?async function deleteBaleSession\(\) \{.*?\n\}\n'
match = re.search(bale_pattern, js, flags=re.DOTALL)
bale_code = match.group(0)

start_bad = js.find('let baleTransactionHash')

# The original code after Bale functions was `// Profile Menu Logic`
# Let's find the LAST occurrence of `// Profile Menu Logic`
p2 = js.rfind('// Profile Menu Logic')

if p2 != -1 and p2 > start_bad:
    clean_js = js[:start_bad] + bale_code + "\n\n" + js[p2:]
    
    # We must also ensure that the original var originalSwitchCrawlerTab = switchCrawlerTab; is restored to const!
    clean_js = clean_js.replace('var originalSwitchCrawlerTab = switchCrawlerTab;', 'const originalSwitchCrawlerTab = switchCrawlerTab;')
    
    with open('web_panel/dashboard/assets/script.js', 'w', encoding='utf-8') as f:
        f.write(clean_js)
        print("Successfully cleaned up JS!")
else:
    print("Failed")
