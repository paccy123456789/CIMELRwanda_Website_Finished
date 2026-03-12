import os
import re

directory = '.'

for filename in os.listdir(directory):
    if filename.endswith('.php'):
        filepath = os.path.join(directory, filename)
        try:
            with open(filepath, 'r', encoding='utf-8') as f:
                content = f.read()
            
            # Replace .html with .php in href attributes
            new_content = re.sub(r'href="([^"]+)\.html"', r'href="\1.php"', content)
            new_content = re.sub(r"href='([^']+)\.html'", r"href='\1.php'", new_content)
            
            if content != new_content:
                with open(filepath, 'w', encoding='utf-8') as f:
                    f.write(new_content)
                print(f"Updated {filename}")
        except Exception as e:
            print(f"Error processing {filename}: {e}")
