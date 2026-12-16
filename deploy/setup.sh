#!/usr/bin/env bash
# One-time server setup for Ubuntu 24.04. Safe to run again.
# Usage, from the repo root: ssh root@HOST 'bash -s' < deploy/setup.sh
set -euo pipefail

APP=ersopilates
BASE=/var/www/$APP
PHP=8.4
DOMAINS="ersopilates.com www.ersopilates.com"

export DEBIAN_FRONTEND=noninteractive

# Composer and the asset build need more than 1 GB of memory at peak.
if ! swapon --show | grep -q /swapfile; then
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

# Ubuntu 24.04 ships PHP 8.3 and Node 18; the app needs PHP 8.4 and Vite needs Node 20+.
apt-get update
apt-get install -y ca-certificates curl gnupg software-properties-common
add-apt-repository -y ppa:ondrej/php
install -d -m 0755 /etc/apt/keyrings
if [ ! -f /etc/apt/keyrings/nodesource.gpg ]; then
    curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --dearmor -o /etc/apt/keyrings/nodesource.gpg
fi
echo 'deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_22.x nodistro main' > /etc/apt/sources.list.d/nodesource.list
apt-get update
apt-get install -y nginx git unzip sqlite3 nodejs certbot python3-certbot-nginx ufw \
    php$PHP-fpm php$PHP-cli php$PHP-sqlite3 php$PHP-mbstring php$PHP-xml php$PHP-curl \
    php$PHP-zip php$PHP-intl php$PHP-bcmath

# Composer, checked against the published installer signature.
if ! command -v composer > /dev/null; then
    expected=$(curl -fsSL https://composer.github.io/installer.sig)
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    actual=$(php$PHP -r "echo hash_file('sha384', '/tmp/composer-setup.php');")
    [ "$expected" = "$actual" ] || { echo 'Composer installer signature mismatch' >&2; exit 1; }
    php$PHP /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
    rm /tmp/composer-setup.php
fi

# The app runs as its own user, not as root or www-data.
id "$APP" > /dev/null 2>&1 || useradd --system --create-home --home-dir "$BASE" --shell /bin/bash "$APP"
chmod 755 "$BASE"

# Releases share the env file, the database and storage.
install -d -o "$APP" -g "$APP" "$BASE/releases" "$BASE/shared" \
    "$BASE/shared/storage/app/public" "$BASE/shared/storage/logs" \
    "$BASE/shared/storage/framework/cache/data" "$BASE/shared/storage/framework/sessions" \
    "$BASE/shared/storage/framework/views" "$BASE/shared/storage/app/private"
# install -d leaves missing parents owned by root, so hand the whole tree to the app user.
chown -R "$APP:$APP" "$BASE/shared"
[ -f "$BASE/shared/database.sqlite" ] || install -o "$APP" -g "$APP" -m 640 /dev/null "$BASE/shared/database.sqlite"

if [ ! -f "$BASE/shared/.env" ]; then
    key="base64:$(head -c 32 /dev/urandom | base64)"
    install -o "$APP" -g "$APP" -m 600 /dev/null "$BASE/shared/.env"
    cat > "$BASE/shared/.env" <<EOF
APP_NAME="ErSo Pilates"
APP_ENV=production
APP_KEY=$key
APP_DEBUG=false
APP_URL=https://ersopilates.com

LOG_CHANNEL=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=warning

DB_CONNECTION=sqlite
DB_DATABASE=$BASE/shared/database.sqlite

QUEUE_CONNECTION=database

ADMIN_EMAILS=

# Until Resend is set up, mail goes to the log.
MAIL_MAILER=log
# MAIL_MAILER=smtp
# MAIL_SCHEME=smtps
# MAIL_HOST=smtp.resend.com
# MAIL_PORT=465
# MAIL_USERNAME=resend
# MAIL_PASSWORD=
MAIL_FROM_ADDRESS=hello@ersopilates.com
MAIL_FROM_NAME="\${APP_NAME}"
EOF
fi

# PHP-FPM pool running as the app user.
cat > /etc/php/$PHP/fpm/pool.d/$APP.conf <<EOF
[$APP]
user = $APP
group = $APP
listen = /run/php/$APP.sock
listen.owner = www-data
listen.group = www-data
pm = ondemand
pm.max_children = 5
pm.process_idle_timeout = 30s
; The studio clip uploaded in the admin is up to 50 MB.
php_admin_value[upload_max_filesize] = 64M
php_admin_value[post_max_size] = 64M
EOF
systemctl restart php$PHP-fpm

# Nginx. \$realpath_root resolves the "current" symlink, so PHP sees the new release
# right after a switch instead of a cached path to the old one.
# certbot later adds HTTPS to this same file, so it is written only once.
if [ ! -f /etc/nginx/sites-available/$APP ]; then
cat > /etc/nginx/sites-available/$APP <<EOF
server {
    listen 80 default_server;
    listen [::]:80 default_server;
    server_name $DOMAINS;
    root $BASE/current/public;
    index index.php;
    charset utf-8;
    client_max_body_size 64m;
    server_tokens off;

    add_header X-Frame-Options SAMEORIGIN always;
    add_header X-Content-Type-Options nosniff always;
    add_header Referrer-Policy strict-origin-when-cross-origin always;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location /build/ {
        expires max;
        access_log off;
        try_files \$uri =404;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|\$) {
        fastcgi_pass unix:/run/php/$APP.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT \$realpath_root;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF
fi
# The upload limit is kept in step on a server set up by an older version of this script.
sed -i 's/client_max_body_size [0-9]*[mM];/client_max_body_size 64m;/' /etc/nginx/sites-available/$APP
ln -sfn /etc/nginx/sites-available/$APP /etc/nginx/sites-enabled/$APP
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

# Queue worker for the request emails. It restarts after each deploy via queue:restart.
cat > /etc/systemd/system/$APP-queue.service <<EOF
[Unit]
Description=$APP queue worker
After=network.target

[Service]
User=$APP
Group=$APP
WorkingDirectory=$BASE/current
ExecStart=/usr/bin/php$PHP $BASE/current/artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
systemctl enable $APP-queue.service

# Scheduler (daily pruning of old requests).
echo "* * * * * $APP /usr/bin/php$PHP $BASE/current/artisan schedule:run > /dev/null 2>&1" > /etc/cron.d/$APP

# SSH by key only; web ports open.
[ -s /root/.ssh/authorized_keys ] || { echo 'No SSH key for root, keeping password login' >&2; exit 1; }
echo 'PasswordAuthentication no' > /etc/ssh/sshd_config.d/10-$APP.conf
systemctl reload ssh
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

echo
echo "Done. Next:"
echo "  - fill ADMIN_EMAILS (and mail settings later) in $BASE/shared/.env"
echo "  - run deploy/deploy.sh"
echo "  - after DNS points here: certbot --nginx -d ${DOMAINS// / -d }"
