# ErSo Pilates

Website and admin panel for ErSo Pilates, a classical Pilates studio in Hermosa Beach, California.

Visitors see a one-page site with sessions, testimonials and a request form. Requests are stored and emailed to the instructor, who manages them, the sessions and the testimonials in an admin panel.

## Stack

- Laravel 13 on PHP 8.4+, SQLite
- Filament 5 admin panel at `/admin`
- Blade and Tailwind CSS 4, self-hosted fonts
- Pest, Larastan at level max, Pint

## Run locally

```bash
composer run setup
php artisan db:seed
composer run dev
```

`setup` installs dependencies, creates `.env`, runs migrations and builds the frontend. The seeder adds the starting sessions only into an empty table.

## Admin access

Only emails listed in `ADMIN_EMAILS` may enter the panel. An empty list denies everyone.

```dotenv
ADMIN_EMAILS=owner@example.com,second@example.com
```

Then create the user:

```bash
php artisan make:filament-user
```

## Background work

- New request emails are queued. Run a worker: `php artisan queue:work`.
- Requests older than 180 days are deleted by a daily scheduled task. Run the scheduler: `php artisan schedule:work` locally, or `schedule:run` from cron in production.
- The queue must stay on the database driver and the same connection as the app data: a request and its email job are saved in one transaction.

## Deploy

One Ubuntu 24.04 server: nginx, PHP-FPM, SQLite, a systemd queue worker and cron for the scheduler. Both scripts run from the repo root.

```bash
ssh root@HOST 'bash -s' < deploy/setup.sh   # once, safe to repeat
ssh root@HOST 'bash -s' < deploy/deploy.sh  # every release of main
```

- Each deploy builds a new release in `/var/www/ersopilates/releases` and then switches the `current` symlink. A failed build leaves the live release untouched.
- `.env`, the database and `storage` live in `/var/www/ersopilates/shared`. `setup.sh` creates `.env` with a fresh key; set `ADMIN_EMAILS` and the mail settings there.
- HTTPS after DNS points to the server: `certbot --nginx -d ersopilates.com -d www.ersopilates.com`.
- Rollback: point `current` to the previous release and run `systemctl reload php8.4-fpm`.

## Checks

```bash
vendor/bin/pint
vendor/bin/phpstan analyse
php artisan test
composer audit && npm audit
```
