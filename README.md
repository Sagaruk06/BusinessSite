# BusinessSite

Business information to a professional, evidence-backed website.

## Setup

1. Install PHP 8.4, Composer, Node 20+, and MySQL 8.
2. Copy `.env.example` to `.env`, set `DB_PASSWORD` and `GEMINI_API_KEY`.
3. Create the database: `mysql -u root -p -e "CREATE DATABASE businesssite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`.
4. Run `composer install`, `npm install`, `php artisan migrate`, `php artisan storage:link`, `npm run build`.
5. Run `php artisan queue:work` and `php artisan serve`.

Verify locally with `php artisan test`, `vendor/bin/pint --test`, and `npm run build`.

Seed the two source-led public demonstrations with `php artisan db:seed --class=DemoBusinessSeeder`. Their URLs are `/p/blue-tokai-demo` and `/p/theobroma-demo`.

## Safety model

Research stores source URLs and status. Contact facts extracted from a source remain `candidate`; only verified facts are sent to Gemini. Missing or inaccessible data is never invented. Generated pages are drafts until explicitly published at `/p/{slug}`.

## Deployment

Set production environment variables (`APP_ENV=production`, `APP_DEBUG=false`, database credentials, `GEMINI_API_KEY`, and a current `GEMINI_MODEL`). Deploy with `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan config:cache`, and `npm run build`. Serve `public/` as the web root, run a supervised `php artisan queue:work`, and use private/object storage for uploads in multi-server environments.

## Demo checklist (five minutes)

1. Register and add a real local business with its official URL and a PDF/photo.
2. Show sources and candidate facts; explain verification.
3. Configure Gemini, generate draft sections, and edit one section.
4. Publish, show the public URL, then unpublish.
5. Show tests, migration status, `.env.example`, and the queue worker.
