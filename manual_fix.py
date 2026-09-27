with open('web_panel/dashboard/assets/script.js', 'r', encoding='utf-8') as f:
    lines = f.readlines()

out = []
skip = False
for i, line in enumerate(lines):
    if "const originalSwitchCrawlerTab = switchCrawlerTab;" in line:
        # Check if we already have it
        if any("const originalSwitchCrawlerTab = switchCrawlerTab;" in l for l in out):
            skip = True
    
    if skip and "function toggleProfileMenu()" in line:
        # End of the block we want to skip maybe?
        # Actually it's easier to just remove the lines 1570 to end, IF they are just duplicates.
        pass

