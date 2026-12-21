"""Build the no-database static package (paint-a-wish-production.zip, saved in Downloads).
Run from the project folder:  python3 scripts/build_static.py"""
import base64, os, shutil, zipfile
ROOT=os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
os.chdir(ROOT)
s=open('resources/app/template.html',encoding='utf-8').read()
def uri(f,m): return f"data:{m};base64,"+base64.b64encode(open('resources/app/assets/'+f,'rb').read()).decode()
s=(s.replace('{{ROOM}}',uri('room.jpg','image/jpeg')).replace('{{LOGO}}',uri('ap-logo.jpg','image/jpeg'))
    .replace('{{ICON}}',uri('ap-logo.svg','image/svg+xml')).replace('{{SPS}}',uri('sps-m.jpg','image/jpeg'))
    .replace('{{SHADES_JSON}}',open('resources/app/shades.json',encoding='utf-8').read().strip()))
assert '{{' not in s
s=s.replace('<p class="fine">Prototype · Shades','<p class="fine">Shades')
assert '<?' not in s, 'page contains "<?" which PHP would try to execute'

php_head='''<?php
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$dir   = rtrim(str_replace('\\\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$base  = ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $dir . '/';
$e     = fn($v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
header('Cache-Control: no-cache');
// Personalise the share preview from the wish in ?w= (names only, never the message)
$w = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($_GET['w'] ?? ''));
$wish = null;
if ($w !== '' && strlen($w) < 4000) {
  $d = json_decode((string)base64_decode(strtr($w, '-_', '+/')), true);
  if (is_array($d)) $wish = $d;
}
$cut = fn($v) => function_exists('mb_substr') ? mb_substr(trim((string)$v), 0, 24) : substr(trim((string)$v), 0, 24);
$ogTitle = $wish ? '🎄 ' . $cut($wish['f'] ?? 'Someone') . ' painted a Christmas wish for ' . $cut($wish['t'] ?? 'you') . '!'
                 : '🎄 Christmas Wishes from Asian Paints Causeway';
$ogDesc  = $wish ? 'Tap to unwrap your wish, painted in a special Asian Paints Causeway colour.'
                 : 'Pick a colour, write a wish, and send it to someone you love.';
$ogUrl   = $base . ($w !== '' ? '?w=' . $w : '');
?>'''
og='''<meta property="og:type" content="website">
<meta property="og:site_name" content="Asian Paints Causeway">
<meta property="og:title" content="<?= $e($ogTitle) ?>">
<meta property="og:description" content="<?= $e($ogDesc) ?>">
<meta property="og:url" content="<?= $e($ogUrl) ?>">
<meta property="og:image" content="<?= $e($base) ?>og-image.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="<?= $e($base) ?>og-image.jpg">
<link rel="canonical" href="<?= $e($ogUrl) ?>">
'''
s=s.replace('<meta name="theme-color"',og+'<meta name="theme-color"',1)
html=php_head+s

htaccess='''# Paint a Wish: Asian Paints Causeway Christmas
DirectoryIndex index.php index.html
Options -Indexes

<IfModule mod_rewrite.c>
  RewriteEngine On
  # Force HTTPS (needed for copy-link and the share sheet)
  RewriteCond %{HTTPS} off
  RewriteCond %{HTTP:X-Forwarded-Proto} !https
  RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
  # Block access to deploy notes
  RewriteRule ^DEPLOY\\.txt$ - [F,L]
</IfModule>

<IfModule mod_deflate.c>
  AddOutputFilterByType DEFLATE text/html text/css application/javascript image/svg+xml
</IfModule>

<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType image/jpeg "access plus 7 days"
  ExpiresByType text/html "access plus 0 seconds"
</IfModule>

<IfModule mod_headers.c>
  Header always set X-Content-Type-Options "nosniff"
  Header always set Referrer-Policy "strict-origin-when-cross-origin"
  Header always set X-Frame-Options "SAMEORIGIN"
</IfModule>
'''
deploy='''PAINT A WISH: cPanel deployment
================================

1. In cPanel open File Manager and go to public_html
   (or a subfolder such as public_html/christmas for example.com/christmas/).
2. Click Upload and upload paint-a-wish-production.zip.
3. Right-click the zip, choose Extract, and extract it into that folder.
4. Turn on "Show Hidden Files" (Settings, top right) and check that .htaccess is there.
5. Make sure the domain has SSL: cPanel > SSL/TLS Status > Run AutoSSL.
6. Open https://your-domain/ (or /christmas/) and send yourself a test wish on WhatsApp.

Files
- index.php     the app (PHP only fills in your domain for WhatsApp/Facebook previews)
- og-image.jpg  the preview image shown when a link is shared
- .htaccess     HTTPS redirect, compression, caching, security headers

Needs PHP 7.4 or later (selectable in cPanel > MultiPHP Manager).
If link previews show an old image, re-scrape at https://developers.facebook.com/tools/debug/
You can delete DEPLOY.txt from the server after setup.
'''
files={'index.php':html.encode(),'.htaccess':htaccess.encode(),'DEPLOY.txt':deploy.encode(),
       'og-image.jpg':open('resources/app/assets/og-image.jpg','rb').read()}
z=os.path.join(os.path.dirname(ROOT),'paint-a-wish-production.zip')  # saved in Downloads, next to the APC folder
if os.path.exists(z): os.remove(z)
with zipfile.ZipFile(z,'w',zipfile.ZIP_DEFLATED) as zf:
    for f,b in files.items(): zf.writestr(f,b)
print('built',z,os.path.getsize(z)//1024,'KB')
