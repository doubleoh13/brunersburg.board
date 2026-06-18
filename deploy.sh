#!/usr/bin/env bash
#
# Deploy Brunersburg Board to production (Vultr).
#
#   ./deploy.sh
#
# Builds assets locally, rsyncs code to the server, then runs the release
# steps (composer, migrations, cache rebuild) as the app user. Never touches
# the server's .env, SQLite database, or uploaded attachments.
#
set -euo pipefail

SSH_USER=jrichhart
SERVER=144.202.61.6
APP=/var/www/brunersburg

cd "$(dirname "$0")"

echo "==> Building front-end assets locally"
ddev exec npm run build

echo "==> Syncing code to ${SERVER}:${APP}"
rsync -az --delete \
  --rsync-path="sudo rsync" \
  --exclude='.git/' --exclude='.ddev/' --exclude='.idea/' --exclude='.agents/' \
  --exclude='.codex/' --exclude='.claude/' --exclude='node_modules/' --exclude='vendor/' \
  --exclude='.env' --exclude='storage/' --exclude='database/*.sqlite*' \
  --exclude='bootstrap/cache/' \
  --exclude='Caddyfile' --exclude='public/hot' --exclude='deploy.sh' \
  -e 'ssh -o BatchMode=yes' \
  ./ "${SSH_USER}@${SERVER}:${APP}/"

echo "==> Running release steps on the server"
ssh -o BatchMode=yes "${SSH_USER}@${SERVER}" 'sudo bash -s' <<'REMOTE'
set -e
cd /var/www/brunersburg
export COMPOSER_ALLOW_SUPERUSER=1
runuser -u www-data -- php8.5 artisan down --retry=15 || true
trap 'runuser -u www-data -- php8.5 artisan up || true' EXIT
composer install --no-dev --optimize-autoloader --no-interaction --quiet
chown -R www-data:www-data /var/www/brunersburg
runuser -u www-data -- php8.5 artisan migrate --force
runuser -u www-data -- php8.5 artisan config:cache
runuser -u www-data -- php8.5 artisan route:cache
runuser -u www-data -- php8.5 artisan view:cache
systemctl reload php8.5-fpm
runuser -u www-data -- php8.5 artisan up
REMOTE

echo "==> Deploy complete: https://brunersburg.app"
