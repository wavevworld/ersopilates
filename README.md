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

## Checks

```bash
vendor/bin/pint
vendor/bin/phpstan analyse
php artisan test
composer audit && npm audit
```
