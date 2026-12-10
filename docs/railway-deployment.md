# Railway production deployment

This repository deploys as a Dockerised Laravel web service.  Create these Railway services in one production project:

1. `customer-api` — source: this repository, deploy with its `Dockerfile`.
2. `mysql` — Railway MySQL plugin/service.
3. `queue-worker` — duplicate the repository service; override its start command with `php artisan queue:work --tries=3 --timeout=120 --sleep=3`.
4. `scheduler` — duplicate the repository service; override its start command with `php artisan schedule:work`.

Do not expose `mysql`, `queue-worker`, or `scheduler` publicly. Generate a public Railway domain only for `customer-api`, then attach a custom API domain such as `api.example.com`.

Keep the web service start command as `apache2-foreground` (the Dockerfile default). Do not run migrations or seeders from the service start command; Railway restarts must not repeat database changes.

The repository includes an additive baseline migration for databases that have only Laravel's default tables. It creates missing application tables from schema definitions only, records the matching historical migration ledger, and does not import table rows. It leaves the existing `migrations` and `personal_access_tokens` tables untouched; `multi_levels` and `socials` are created by their current project migrations.

The schema snapshot does not contain the `navigations` table. The additive `2026_12_09_000000_create_navigation_table_if_missing` migration creates that table empty when it is absent; it does not restore navigation rows.

For an empty/incomplete Railway database, run the baseline by itself first, then run the remaining project migrations:

```sh
php artisan migrate --path=database/migrations/2023_05_09_000000_create_railway_baseline.php --force
php artisan migrate --force
```

Do not run seeders or enable migrations in the service start command as part of this recovery. The baseline is additive and intentionally cannot be rolled back because subsequent application writes may depend on its tables.

## Required production variables: customer-api, queue-worker, scheduler

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.example.com
FORCE_HTTPS=true
LOG_CHANNEL=stderr
DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
CACHE_DRIVER=database
SESSION_DRIVER=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=s3
```

Also add a newly generated `APP_KEY`, mail provider credentials, R2/S3 credentials, M-Pesa credentials, market-data key, MT5/trading-service URL and token, and Firebase server credentials. Set the same private variables on worker and scheduler services.

Never paste live credentials into Git, Android code, or a client-side API response.

## First deployment sequence

1. Deploy `customer-api` and generate its temporary Railway domain.
2. Verify the baseline database schema and review pending migrations before running `php artisan migrate --force`; then run `php artisan storage:link`.
3. Add the custom API domain and update `APP_URL` to it.
4. Update the public M-Pesa callback URL to the new HTTPS API URL.
5. Deploy the worker and scheduler services, then inspect their logs.
6. Rotate the R2 credentials that previously appeared in the local template.

The current Railway production web service is `customer-portal`, available at `https://customer-portal-production-dda97425.up.railway.app/`. The public homepage has been verified after the schema recovery. The recovery imports no application rows and runs no seeders, so the database has no restored site settings, admin account, or customer data.

The `/api/trading/*` routes are server-to-server endpoints protected by `TRADING_PLATFORM_CRM_BEARER_TOKEN`. Keep that token on a trusted backend; never bundle it in the Android APK. Configure and verify a separate mobile-client authentication flow before using these endpoints directly from the app.
