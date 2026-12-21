"""Build the app page served by Laravel: resources/app/template.html + resources/app/assets/
-> resources/app/index.html (images embedded). Run from the project folder:
    python3 scripts/build_app.py"""
import base64, os
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
os.chdir(ROOT)
s = open('resources/app/template.html', encoding='utf-8').read()
def uri(f, m): return f"data:{m};base64," + base64.b64encode(open('resources/app/assets/' + f, 'rb').read()).decode()
s = (s.replace('{{ROOM}}', uri('room.jpg', 'image/jpeg')).replace('{{LOGO}}', uri('ap-logo.jpg', 'image/jpeg'))
      .replace('{{ICON}}', uri('ap-logo.svg', 'image/svg+xml')).replace('{{SPS}}', uri('sps-m.jpg', 'image/jpeg'))
      .replace('{{SHADES_JSON}}', open('resources/app/shades.json', encoding='utf-8').read().strip()))
assert '{{' not in s and s.count('<!--APP_HEAD-->') == 1
open('resources/app/index.html', 'w', encoding='utf-8').write(s.replace('<p class="fine">Prototype · Shades', '<p class="fine">Shades'))
print('built resources/app/index.html')
