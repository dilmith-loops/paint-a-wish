#!/bin/bash
# Builds a production zip for Paint a Wish on its own domain (default apcwish.com), with no .sql files:
# the tables are created with `php artisan migrate`.
#
#   apcwish-app/    the Laravel app and its .env. Goes in the cPanel home folder, NEXT TO public_html,
#                   so code, settings and logs are never reachable from the web.
#   public_html/    the only web-served files (index.php, .htaccess, images, admin CSS).
#   SETUP.txt       the steps.
#
# Usage:  bash scripts/build_domain.sh [domain]          e.g.  bash scripts/build_domain.sh apcwish.com
set -euo pipefail
cd "$(dirname "$0")/.."
DOMAIN=${1:-apcwish.com}
APPDIR=apcwish-app
ROOT=$PWD; TMP=$(mktemp -d); OUT=$TMP/out; trap 'rm -rf "$TMP"' EXIT
ZIP="$(dirname "$ROOT")/${DOMAIN%%.*}-production.zip"
COMPOSER=${COMPOSER_BIN:-$(command -v composer || echo /Users/temp/.local/bin/composer)}

python3 scripts/build_app.py >/dev/null
mkdir -p "$OUT/public_html"
rsync -a ./ "$OUT/$APPDIR/" \
  --exclude vendor --exclude node_modules --exclude /public --exclude .env --exclude '.env.backup*' \
  --exclude 'database/*.sqlite' --exclude .phpunit.result.cache --exclude .git --exclude AGENTS.md --exclude CLAUDE.md \
  --exclude 'storage/logs/*.log' --exclude 'storage/framework/sessions/*' --exclude 'storage/framework/views/*.php' \
  --exclude 'storage/framework/cache/data/*' --exclude 'bootstrap/cache/*.php' --exclude .boost --exclude .mcp.json \
  --exclude /scripts --exclude /tests --exclude /DEPLOY.md --exclude /.cpanel.yml --exclude phpunit.xml \
  --exclude /resources/app/assets --exclude /resources/app/template.html --exclude .claude
for d in storage/app/public storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache; do
  mkdir -p "$OUT/$APPDIR/$d"; [ -e "$OUT/$APPDIR/$d/.gitignore" ] || printf '*\n!.gitignore\n' > "$OUT/$APPDIR/$d/.gitignore"; done
(cd "$OUT/$APPDIR" && "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-scripts --quiet)

rsync -a public/ "$OUT/public_html/" --exclude hot --exclude storage
# Front controller: find the app folder next to this web folder (public_html, or an addon domain's own folder),
# or one level further up (an addon domain inside public_html).
python3 - "$OUT/public_html/index.php" "$APPDIR" <<'PY'
import sys
p, app = sys.argv[1], sys.argv[2]
s = open(p).read()
find = f"""
// Paint a Wish: the app lives outside the web folder, in ~/{app}
$appBase = null;
foreach ([dirname(__DIR__).'/{app}', dirname(__DIR__, 2).'/{app}'] as $candidate) {{
    if (is_file($candidate.'/bootstrap/app.php')) {{ $appBase = $candidate; break; }}
}}
if ($appBase === null) {{
    http_response_code(500);
    exit('Setup: the {app} folder was not found next to this website folder.');
}}
"""
s = s.replace("define('LARAVEL_START', microtime(true));", "define('LARAVEL_START', microtime(true));\n" + find, 1)
s = s.replace("__DIR__.'/../storage/", "$appBase.'/storage/").replace("__DIR__.'/../vendor/", "$appBase.'/vendor/")
s = s.replace("$app = require_once __DIR__.'/../bootstrap/app.php';", "$app = require_once $appBase.'/bootstrap/app.php';\n$app->usePublicPath(__DIR__);")
assert s.count("$appBase.'/") == 3 and '__DIR__.\'/../' not in s, s
open(p, 'w').write(s)
PY
# HTTPS, one canonical host (no www), security headers, hide the PHP version
python3 - "$OUT/public_html/.htaccess" "$DOMAIN" <<'PY'
import sys
p, domain = sys.argv[1], sys.argv[2]
s = open(p).read()
esc = domain.replace('.', r'\.')
s = s.replace("    RewriteEngine On\n", f"""    RewriteEngine On

    # Force HTTPS and the bare domain (www.{domain} -> {domain})
    RewriteCond %{{HTTPS}} off [OR]
    RewriteCond %{{HTTP_HOST}} ^www\\.{esc}$ [NC]
    RewriteRule ^ https://{domain}%{{REQUEST_URI}} [L,R=301]
""", 1)
s += """
<IfModule mod_headers.c>
  Header always set Strict-Transport-Security "max-age=31536000"
  Header always set X-Content-Type-Options "nosniff"
  Header always set Referrer-Policy "strict-origin-when-cross-origin"
  Header always set X-Frame-Options "SAMEORIGIN"
  Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"
  Header always unset X-Powered-By
  Header unset X-Powered-By
</IfModule>
"""
open(p, 'w').write(s)
PY

# Production settings: only the three database lines are left to fill in
KEY="base64:$(openssl rand -base64 32)"
sed -e "s#^APP_NAME=.*#APP_NAME=\"Paint a Wish\"#" -e "s#^APP_ENV=.*#APP_ENV=production#" -e "s#^APP_KEY=.*#APP_KEY=$KEY#" \
    -e "s#^APP_DEBUG=.*#APP_DEBUG=false#" -e "s#^APP_URL=.*#APP_URL=https://$DOMAIN#" \
    -e "s#^APP_TIMEZONE=.*#APP_TIMEZONE=Asia/Colombo#" -e "s#^LOG_LEVEL=.*#LOG_LEVEL=warning#" \
    -e "s#^DB_CONNECTION=.*#DB_CONNECTION=mysql#" -e "s#^\#* *DB_HOST=.*#DB_HOST=localhost#" -e "s#^\#* *DB_PORT=.*#DB_PORT=3306#" \
    -e "s#^\#* *DB_DATABASE=.*#DB_DATABASE=CPANELUSER_apcwish#" -e "s#^\#* *DB_USERNAME=.*#DB_USERNAME=CPANELUSER_apcwish#" \
    -e "s#^\#* *DB_PASSWORD=.*#DB_PASSWORD=CHANGE_ME#" -e "s#^SESSION_ENCRYPT=.*#SESSION_ENCRYPT=true#" \
    ./.env.example > "$OUT/$APPDIR/.env"
grep -q '^SESSION_SECURE_COOKIE=' "$OUT/$APPDIR/.env" || echo "SESSION_SECURE_COOKIE=true" >> "$OUT/$APPDIR/.env"
for k in APP_ENV=production APP_DEBUG=false "APP_URL=https://$DOMAIN" DB_CONNECTION=mysql DB_PASSWORD=CHANGE_ME SESSION_ENCRYPT=true; do
  grep -q "^$k" "$OUT/$APPDIR/.env" || { echo "missing $k in .env"; exit 1; }; done
chmod 600 "$OUT/$APPDIR/.env"

cat > "$OUT/SETUP.txt" <<TXT
PAINT A WISH: SETUP ON $DOMAIN (cPanel)
=======================================

The zip has two folders:
  $APPDIR/   the app, its settings (.env) and logs. Goes in your cPanel HOME folder, never inside public_html.
  public_html/   the website itself. Its contents go in the domain's web folder.

1. SSL. cPanel > SSL/TLS Status: make sure $DOMAIN and www.$DOMAIN have a certificate (run AutoSSL if not).
   The site redirects everything to https://$DOMAIN.

2. DATABASE. cPanel > MySQL Databases:
   - create a database, e.g. apcwish      (cPanel names it CPANELUSER_apcwish)
   - create a user with a strong password
   - add the user to the database with ALL PRIVILEGES

3. UPLOAD. cPanel > File Manager, in your home folder (/home/CPANELUSER):
   - upload this zip and Extract it
   - you now have /home/CPANELUSER/$APPDIR
   - move everything inside the extracted public_html/ into the domain's web folder:
       main domain of the account   -> /home/CPANELUSER/public_html
       addon domain                 -> the "Document Root" shown in cPanel > Domains (e.g. /home/CPANELUSER/$DOMAIN)
     Tick "Show Hidden Files" in File Manager Settings so .htaccess and .env are moved and visible too.
     If that folder already has an old index.html or index.php, delete them first.

4. SETTINGS. Edit /home/CPANELUSER/$APPDIR/.env and fill in the three lines from step 2:
       DB_DATABASE=CPANELUSER_apcwish
       DB_USERNAME=CPANELUSER_apcwish
       DB_PASSWORD=the password
   Everything else is already set for production (APP_URL=https://$DOMAIN, debug off, new secret APP_KEY).
   Keep APP_KEY the same from now on.

5. TABLES AND ADMIN. cPanel > Terminal:
       cd ~/$APPDIR
       php artisan migrate --force
       php artisan admin:create you@example.com "Your Name" --generate
       php artisan optimize
   admin:create prints a strong password ONCE. Copy it somewhere safe. Add more admins later in Admin > Admins.
   If "php" is too old (Laravel needs 8.3+), choose PHP 8.4 for the domain in cPanel > MultiPHP Manager,
   or use /opt/cpanel/ea-php84/root/usr/bin/php instead of php.

6. CHECK
   https://$DOMAIN               the landing page
   https://$DOMAIN/admin         admin login
   Paint a test wish, open its link on your phone, then hide or keep it in Admin > Wishes.

UPDATING LATER: upload the new files over the old ones (keep $APPDIR/.env), then in Terminal:
       cd ~/$APPDIR && php artisan migrate --force && php artisan optimize:clear && php artisan optimize
TXT

rm -f "$ZIP"
(cd "$OUT" && zip -qr -X "$ZIP" "$APPDIR" public_html SETUP.txt)
ls -lh "$ZIP"
