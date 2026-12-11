#!/usr/bin/env bash
# Deploy the main branch as a new release and switch to it.
# Usage, from the repo root: ssh root@HOST 'bash -s' < deploy/deploy.sh
# -E makes the ERR trap fire for failures inside functions too.
set -Eeuo pipefail

APP=ersopilates
BASE=/var/www/$APP
PHP=8.4
REPO=https://github.com/wavevworld/ersopilates.git
BRANCH=main
KEEP=5

RELEASE=$BASE/releases/$(date +%Y%m%d%H%M%S)

as_app() {
    sudo -u "$APP" -H bash -c "cd '$RELEASE' && $1"
}

grep -q '^APP_KEY=base64:' "$BASE/shared/.env" || { echo "No APP_KEY in $BASE/shared/.env, run setup.sh first" >&2; exit 1; }

# Build the new release next to the live one. If any step fails, the site keeps
# serving the old release and the broken one is removed.
trap 'echo "Deploy failed, removing $RELEASE" >&2; rm -rf "$RELEASE"' ERR

sudo -u "$APP" -H git clone --quiet --depth 1 --branch "$BRANCH" "$REPO" "$RELEASE"
rm -rf "$RELEASE/storage"
ln -s "$BASE/shared/storage" "$RELEASE/storage"
ln -s "$BASE/shared/.env" "$RELEASE/.env"

as_app "composer install --no-dev --optimize-autoloader --no-interaction --no-progress"
as_app "npm ci --no-audit --no-fund && npm run build && rm -rf node_modules"

# Migrations run against the shared database while the old release still serves,
# so they have to stay compatible with the previous code.
as_app "php$PHP artisan migrate --force"
# public/ is part of each release, so each one needs its own public/storage link to the
# uploads in the shared storage.
as_app "php$PHP artisan storage:link"
as_app "php$PHP artisan optimize && php$PHP artisan filament:optimize"

trap - ERR

# Atomic switch: rename a new symlink over the old one.
ln -sfn "$RELEASE" "$BASE/current.new"
mv -T "$BASE/current.new" "$BASE/current"

systemctl reload php$PHP-fpm
systemctl restart $APP-queue.service

# Keep the last releases for a quick rollback.
ls -1dt "$BASE"/releases/* | tail -n +$((KEEP + 1)) | xargs -r rm -rf

echo "Deployed $(sudo -u "$APP" git -C "$RELEASE" rev-parse --short HEAD) to $RELEASE"
