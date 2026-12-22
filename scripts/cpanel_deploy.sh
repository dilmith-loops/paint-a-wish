#!/bin/bash
# Deploys this repository on a cPanel server. cPanel runs it from the repository
# folder after each pull or push (see .cpanel.yml). It can also be run by hand over SSH:
#   cd <repository folder> && bash scripts/cpanel_deploy.sh
#
# Two layouts:
#  In place   the repository folder IS the running app (it has its own .env), e.g. cloned straight into
#             ~/uat.loopsintegrated.co/apc. The script installs packages, updates the database and
#             refreshes the caches there. Nothing is copied anywhere else.
#  Separate   the repository lives elsewhere (e.g. ~/repositories/paint-a-wish) and the script copies:
#             ~/apc-app            the Laravel app (outside public_html, so code and .env are never web-served)
#             ~/public_html/apc    the public folder (index.php, admin CSS, images)
#
# Never overwrites: apc-app/.env, apc-app/storage (logs, sessions), apc-app/vendor (rebuilt by Composer).
# Override the folders or PHP binary in ~/.apc-deploy (e.g. PHP_BIN=/opt/cpanel/ea-php84/root/usr/bin/php).
set -euo pipefail
REPO=$(cd "$(dirname "$0")/.." && pwd)
[ -f "$HOME/.apc-deploy" ] && . "$HOME/.apc-deploy"
APP=${APP_DIR:-$HOME/apc-app}
WEB=${WEB_DIR:-$HOME/public_html/apc}
APP_URL_DEFAULT=${APP_URL_DEFAULT:-https://uat.loopsintegrated.co/apc}
log(){ echo "[deploy $(date '+%H:%M:%S')] $*"; }
php_ok(){ [ -x "$(command -v "$1" 2>/dev/null)" ] && "$1" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null; }
# cPanel's default "php" in a deploy task can be older than the site's PHP: pick the first new enough one.
if [ -n "${PHP_BIN:-}" ]; then PHP=$PHP_BIN; else
  PHP=php
  for c in php /opt/cpanel/ea-php85/root/usr/bin/php /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php /usr/local/bin/php; do
    if php_ok "$c"; then PHP=$c; break; fi; done
fi

"$PHP" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' || {
  log "ERROR: $("$PHP" -r 'echo PHP_VERSION;') is too old (Laravel needs PHP 8.3+). Set PHP_BIN in ~/.apc-deploy, e.g. /opt/cpanel/ea-php84/root/usr/bin/php"; exit 1; }

# Composer: the server's own, cPanel's, or a local copy downloaded once
COMPOSER=$(command -v composer || true)
[ -z "$COMPOSER" ] && [ -x /opt/cpanel/composer/bin/composer ] && COMPOSER=/opt/cpanel/composer/bin/composer
if [ -z "$COMPOSER" ]; then
  mkdir -p "$HOME/bin"
  if [ ! -f "$HOME/bin/composer.phar" ]; then
    log "Downloading Composer to ~/bin/composer.phar"
    "$PHP" -r "copy('https://getcomposer.org/download/latest-stable/composer.phar', getenv('HOME').'/bin/composer.phar');"
  fi
  COMPOSER="$PHP $HOME/bin/composer.phar"
fi

# ---------- In place: this folder is the live app ----------
if [ -f "$REPO/.env" ] && [ -z "${APP_DIR:-}" ]; then
  log "In-place deploy in $REPO (PHP $("$PHP" -r 'echo PHP_VERSION;'))"
  for d in storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; do
    mkdir -p "$REPO/$d"; done
  log "Installing PHP packages"
  (cd "$REPO" && COMPOSER_ALLOW_SUPERUSER=1 $COMPOSER install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet)
  log "Updating the database"
  (cd "$REPO" && "$PHP" artisan migrate --force --no-interaction)
  log "Refreshing config, route and view caches"
  (cd "$REPO" && "$PHP" artisan optimize:clear --no-interaction >/dev/null && "$PHP" artisan optimize --no-interaction >/dev/null)
  log "Done: $(cd "$REPO" && "$PHP" artisan about --only=environment 2>/dev/null | grep -i 'url' | head -1 | xargs)"
  exit 0
fi

# ---------- Separate: copy the app out of the repository ----------
log "Copying app to $APP"
mkdir -p "$APP"
rsync -a --delete "$REPO/" "$APP/" \
  --exclude /.git --exclude /.env --exclude /vendor --exclude /node_modules --exclude /storage \
  --exclude /public --exclude /scripts --exclude /tests --exclude /resources/app/assets --exclude /resources/app/template.html \
  --exclude /.cpanel.yml --exclude /DEPLOY.md --exclude /CLAUDE.md --exclude /AGENTS.md --exclude '/database/*.sqlite' \
  --exclude '/bootstrap/cache/*.php' --exclude /.claude --exclude /.boost --exclude /.mcp.json
for d in storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; do
  mkdir -p "$APP/$d"; done

log "Installing PHP packages"
(cd "$APP" && COMPOSER_ALLOW_SUPERUSER=1 $COMPOSER install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet)

# First deploy: create .env and stop until the database details are filled in
if [ ! -f "$APP/.env" ]; then
  sed -e 's#^APP_ENV=.*#APP_ENV=production#' -e 's#^APP_DEBUG=.*#APP_DEBUG=false#' \
      -e "s#^APP_URL=.*#APP_URL=$APP_URL_DEFAULT#" -e 's#^LOG_LEVEL=.*#LOG_LEVEL=warning#' \
      -e 's#^DB_PASSWORD=.*#DB_PASSWORD=CHANGE_ME#' -e 's#^SESSION_ENCRYPT=.*#SESSION_ENCRYPT=true#' \
      "$APP/.env.example" > "$APP/.env"
  echo "SESSION_SECURE_COOKIE=true" >> "$APP/.env"
  chmod 600 "$APP/.env"
  (cd "$APP" && "$PHP" artisan key:generate --force --no-interaction)
fi
if grep -q '^DB_PASSWORD=CHANGE_ME' "$APP/.env"; then
  log "STOP: fill in DB_DATABASE, DB_USERNAME and DB_PASSWORD in $APP/.env (cPanel File Manager), then deploy again."
  exit 1
fi

log "Updating the database"
(cd "$APP" && "$PHP" artisan migrate --force --no-interaction)

log "Publishing public files to $WEB"
mkdir -p "$WEB"
rsync -a "$REPO/public/" "$WEB/" --exclude index.php --exclude .htaccess --exclude hot --exclude storage
APP="$APP" WEB="$WEB" REPO="$REPO" "$PHP" -r '
$app = getenv("APP"); $web = getenv("WEB"); $repo = getenv("REPO");
$i = file_get_contents("$repo/public/index.php");
$i = str_replace(["__DIR__.\x27/../storage/", "__DIR__.\x27/../vendor/"], ["\x27$app/storage/", "\x27$app/vendor/"], $i);
$i = str_replace("\$app = require_once __DIR__.\x27/../bootstrap/app.php\x27;", "\$app = require_once \x27$app/bootstrap/app.php\x27;\n\$app->usePublicPath(__DIR__);", $i);
if (substr_count($i, $app) !== 3) { fwrite(STDERR, "index.php paths not rewritten\n"); exit(1); }
file_put_contents("$web/index.php", $i);
$h = file_get_contents("$repo/public/.htaccess");
$h = preg_replace("/    RewriteEngine On\n/", "    RewriteEngine On\n\n    # Force HTTPS\n    RewriteCond %{HTTPS} off\n    RewriteCond %{HTTP:X-Forwarded-Proto} !https\n    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]\n", $h, 1);
$h .= "\n<IfModule mod_headers.c>\n  Header always set X-Content-Type-Options \"nosniff\"\n  Header always set Referrer-Policy \"strict-origin-when-cross-origin\"\n  Header always set X-Frame-Options \"SAMEORIGIN\"\n</IfModule>\n";
file_put_contents("$web/.htaccess", $h);'

log "Caching config, routes and views"
(cd "$APP" && "$PHP" artisan optimize:clear --no-interaction >/dev/null && "$PHP" artisan optimize --no-interaction >/dev/null)
log "Done: $(cd "$APP" && "$PHP" artisan about --only=environment 2>/dev/null | grep -i 'url' | head -1 | xargs)"
