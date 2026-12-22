#!/bin/bash
# Builds ~/Downloads/paint-a-wish-laravel-cpanel.zip from this Laravel project
#   apc-app/            Laravel app (goes NEXT TO public_html, not inside it)
#   public_html/apc/    public folder (goes inside public_html)
#   .env.cpanel, schema.sql, DEPLOY.md
# Run from the project folder:  bash scripts/build_cpanel.sh
set -euo pipefail
cd "$(dirname "$0")/.."
ROOT=$PWD; TMP=$(mktemp -d); OUT=$TMP/laravel-cpanel; ZIP="$(dirname "$ROOT")/paint-a-wish-laravel-cpanel.zip"; trap 'rm -rf "$TMP"' EXIT; COMPOSER=${COMPOSER_BIN:-$(command -v composer || echo /Users/temp/.local/bin/composer)}
python3 scripts/build_app.py
rm -rf "$OUT" && mkdir -p "$OUT/public_html"
rsync -a ./ "$OUT/apc-app/" \
  --exclude vendor --exclude node_modules --exclude /public --exclude .env --exclude '.env.backup*' \
  --exclude 'database/*.sqlite' --exclude .phpunit.result.cache --exclude .git --exclude AGENTS.md --exclude CLAUDE.md \
  --exclude 'storage/logs/*.log' --exclude 'storage/framework/sessions/*' --exclude 'storage/framework/views/*.php' \
  --exclude 'storage/framework/cache/data/*' --exclude 'bootstrap/cache/*.php' --exclude .boost --exclude .mcp.json --exclude /scripts --exclude /DEPLOY.md --exclude /resources/app/assets --exclude /resources/app/template.html --exclude .claude
for d in storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache; do
  mkdir -p "$OUT/apc-app/$d"; [ -e "$OUT/apc-app/$d/.gitignore" ] || printf '*\n!.gitignore\n' > "$OUT/apc-app/$d/.gitignore"; done
(cd "$OUT/apc-app" && "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-scripts --quiet)
rsync -a public/ "$OUT/public_html/apc/" --exclude hot --exclude storage
# point the public front controller at the app folder two levels up
python3 - "$OUT/public_html/apc/index.php" <<'PY'
import sys;p=sys.argv[1];s=open(p).read()
s=s.replace("__DIR__.'/../storage/","__DIR__.'/../../apc-app/storage/").replace("__DIR__.'/../vendor/","__DIR__.'/../../apc-app/vendor/")
s=s.replace("$app = require_once __DIR__.'/../bootstrap/app.php';","$app = require_once __DIR__.'/../../apc-app/bootstrap/app.php';\n$app->usePublicPath(__DIR__);")
assert s.count('apc-app')==3, s; open(p,'w').write(s)
PY
# force HTTPS on the live site
python3 - "$OUT/public_html/apc/.htaccess" <<'PY'
import sys;p=sys.argv[1];s=open(p).read()
s=s.replace("    RewriteEngine On\n","    RewriteEngine On\n\n    # Force HTTPS\n    RewriteCond %{HTTPS} off\n    RewriteCond %{HTTP:X-Forwarded-Proto} !https\n    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]\n",1)
s+='\n<IfModule mod_headers.c>\n  Header always set X-Content-Type-Options "nosniff"\n  Header always set Referrer-Policy "strict-origin-when-cross-origin"\n  Header always set X-Frame-Options "SAMEORIGIN"\n</IfModule>\n'
open(p,'w').write(s)
PY
KEY="base64:$(openssl rand -base64 32)"
sed -e "s#^APP_NAME=.*#APP_NAME=\"Paint a Wish\"#" -e "s#^APP_ENV=.*#APP_ENV=production#" -e "s#^APP_KEY=.*#APP_KEY=$KEY#" \
    -e "s#^APP_DEBUG=.*#APP_DEBUG=false#" -e "s#^APP_URL=.*#APP_URL=https://uat.loopsintegrated.co/apc#" \
    -e "s#^LOG_LEVEL=.*#LOG_LEVEL=warning#" -e "s#^DB_DATABASE=.*#DB_DATABASE=cpaneluser_paintwish#" \
    -e "s#^DB_USERNAME=.*#DB_USERNAME=cpaneluser_paintwish#" -e "s#^DB_PASSWORD=.*#DB_PASSWORD=CHANGE_ME#" \
    -e "s#^SESSION_ENCRYPT=.*#SESSION_ENCRYPT=true#" \
    ./.env.example > "$OUT/.env.cpanel"
echo "SESSION_SECURE_COOKIE=true" >> "$OUT/.env.cpanel"
php scripts/dump_schema.php "$ROOT" > "$OUT/schema.sql"
grep -q "^create table \`users\`" "$OUT/schema.sql" && grep -q "^insert into \`users\`" "$OUT/schema.sql" \
  || { echo "schema.sql is incomplete (no users table or admin):"; head -5 "$OUT/schema.sql"; exit 1; }
cp DEPLOY.md "$OUT/DEPLOY.md"
cp scripts/upgrade-2026-12-21.sql "$OUT/upgrade-2026-12-21.sql"
rm -f "$ZIP"
(cd "$OUT" && zip -qr -X "$ZIP" apc-app public_html .env.cpanel schema.sql upgrade-2026-12-21.sql DEPLOY.md)
ls -lh "$ZIP"
