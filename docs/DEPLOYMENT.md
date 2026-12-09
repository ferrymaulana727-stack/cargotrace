# CargoTrace production runbook

## Hosting choice

The first candidate for a noncommercial UAS demonstration is [alwaysdata Free](https://www.alwaysdata.com/en/offers/). The [Laravel hosting page](https://www.alwaysdata.com/en/laravel-hosting/) advertises registration without a credit card, while the [Free signup form](https://www.alwaysdata.com/en/register/?p=2012) displays a card-validation step. Proceed with alwaysdata only when the active form allows card-free signup. The provider documents [SSH](https://help.alwaysdata.com/en/docs/web-hosting/remote-access/ssh/), [Composer](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/packages/) and [MariaDB](https://help.alwaysdata.com/en/docs/web-hosting/databases/mariadb/). The plan has a shared 1 GB disk quota, 256 MB RAM, one-quarter CPU, and an alwaysdata.net address for the site. Run a production asset build outside the hosting account if a build exceeds its memory allowance.

The existing Dockerfile and Render blueprint are an alternative for a short demonstration. [Render Free](https://render.com/docs/free) can sleep after inactivity and its free PostgreSQL database expires after 30 days. PostgreSQL should receive a full migration and smoke test before relying on that blueprint. Render may request account verification. The preferred alwaysdata deployment uses MariaDB. Confirm course approval if MySQL 8 specifically is required.

## Deploy on alwaysdata

1. Create the account and a dedicated MariaDB database and database user in the provider panel. Keep credentials in the provider terminal and private configuration.
2. Publish the audited code to the authorized GitHub repository. In the provider SSH terminal, clone it to a private application directory such as `~/cargotrace`.
3. Select PHP 8.4 for the site and use the same PHP version for Composer and Artisan. Set the site's document root to `cargotrace/public`. Confirm the runtime has PDO MySQL, OpenSSL, mbstring, and cURL.
4. In the project directory run `composer install --no-dev --optimize-autoloader --no-interaction`. Build with `npm ci` and `npm run build` in a trusted build environment and transfer `public/build` to the host if it was built elsewhere. The manifest is required and build output is ignored by Git.
5. Create the production environment file outside the web document root with restricted file permissions. Copy `.env.example` as a template. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<account>.alwaysdata.net`, `SESSION_SECURE_COOKIE=true`, `DB_CONNECTION=mariadb` and the host's database connection fields. Run `php artisan key:generate --force` once when creating this installation. Preserve the key across deployments.
6. Run `php artisan migrate --force` and `php artisan optimize`. Ensure Laravel can write to `storage` and `bootstrap/cache`. For a new synthetic demo database, run `php artisan db:seed --force` once. Demo account passwords are randomized for production. Avoid reseeding an established operational database.
7. If provisioning a fresh admin, run `php artisan cargo:account <private-admin-email> admin --name="CargoTrace Admin"`. Enter the password at the hidden prompt. To make a seeded demo shipment visible to the examiner, reset the matching customer account with `php artisan cargo:account <seeded-customer-email> customer --reset`. Provide that demo password privately. Provision staff demo access separately and share it only for the scheduled demo.
8. Use a private browser window to check `/up`, HTTPS, login, a shipment from each group, permission boundaries, the map, a temporary change to an ETA, and API authentication. Confirm that a missing API URL and an invalid payload return JSON without a trace. Record the deployed commit and the public URL.

## Card-free alternative using EthioDeploy

The provider's [Laravel guide](https://ethiodeploy.com/deploy/laravel) lists GitHub sign-in, a MySQL add-on with 512 MB, automatic Vite builds, HTTPS, and no card for Free. The app sleeps after 30 minutes of inactivity and wakes with the next request.

1. Sign in with GitHub and give the hosting integration access to the CargoTrace repository only. Create a Free project from `main` and add a MySQL database.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, the assigned HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `DB_CONNECTION=mysql`, and `QUEUE_CONNECTION=sync`. The MySQL configuration accepts the provider's `DATABASE_URL`. Keep a stable app key in the project's secret settings.
3. Set the start command to `php artisan migrate --force && ethiodeploy-start` following the provider guide. Seed synthetic data once using an authorized host terminal or one-time task and provision credentials separately. Verify which run/terminal features the Free dashboard exposes before selecting this host for the examiner demo.
4. Test the public URL after both a fresh deployment and an idle wake-up.

## Docker alternative

Pass a persistent `APP_KEY`, set production/debug variables, and configure the external database. Demo data is disabled by default. Set `SEED_DEMO_DATA=true` only for an empty synthetic demo database. A Docker build includes Vite assets. Use a persistent database and ensure the hosting proxy supplies HTTPS. If a previous deployment used the older demo seed, rotate existing demo passwords with the account command and revoke old credentials before sharing a public link.

The repository and hosting URLs should appear in the submission only after they have been verified from a signed-out browser.
