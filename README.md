# BusinessSite

BusinessSite is a Laravel application for collecting business evidence, reviewing facts, and generating, editing, previewing, and publishing business websites. AI output is treated as a draft: owners review its evidence before it can become public.

## Features

- Account registration and user-owned business records.
- Business name, city, website, Google Business listing, social links, PDF, and image inputs.
- Source-linked candidate facts, verification/rejection, and owner clarification for conflicting values.
- Optional Google Custom Search research and static extraction from submitted URLs.
- Gemini-generated draft sections, individual section editing/regeneration, private preview, publish/unpublish, and public URLs.
- Responsive category themes and uploaded business images.

## Requirements

- PHP **8.3+** and Composer; PHP extensions include `curl`, `dom`, `fileinfo`, `iconv`, `mbstring`, `openssl`, `pdo_mysql`, `xml`, `xmlwriter`, and `zlib`.
- MySQL with JSON column support (MySQL 8 recommended).
- Node.js **20.19+** or **22.12+** and npm (Vite 8 requirement).

## Local setup

Run these commands from the repository root. Create a new database for a first-time installation; for an existing database, back it up and do not use `migrate:fresh`.

```powershell
composer install
Copy-Item .env.example .env
```

Create the database, then set its connection details in `.env`:

```sh
mysql -u root -p -e "CREATE DATABASE businesssite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. Keep the default `QUEUE_CONNECTION=database`, `SESSION_DRIVER=database`, and `CACHE_STORE=database` unless you have configured alternatives. Then run:

```sh
php artisan key:generate
php artisan migrate
npm install
npm run build
```

Start the application and its database-backed queue worker in separate terminals:

```sh
php artisan serve --host=127.0.0.1 --port=8000
php artisan queue:work --tries=3
```

Open `http://127.0.0.1:8000`. For frontend hot reload during development, run `npm run dev` in another terminal instead of relying on the production build. Register an account at `/register`.

Business uploads use Laravel's private `local` disk and are served through application routes; a public `storage:link` is not required for them.

## External services

### Gemini website generation

Set these in `.env` to enable generation and section regeneration:

```dotenv
GEMINI_API_KEY=your-key
GEMINI_MODEL=gemini-3.5-flash-lite
```

Generation requires a verified business name, at least one verified fact, no unresolved conflicts, and a running queue worker. The configured Gemini API receives the verified business facts used for generation, potentially including contact values. It is instructed to omit unsupported content, but AI output still requires owner review; field references are not an automatic semantic fact-check.

### Google Custom Search

Set both values to enable the optional Custom Search JSON API:

```dotenv
SEARCH_API_KEY=your-key
SEARCH_ENGINE_ID=your-search-engine-id
```

The app makes a business-name-and-city query and processes returned result URLs with the same static HTML extractor used for submitted links. Without both settings, submitted website, social, and Google Business URLs can still be researched, but no Google web-search query runs. Search coverage depends on the configured engine, API quota, and source accessibility. Search API failures are not currently reported as a distinct, detailed user-facing error.

## Evidence and upload limitations

- Accepted uploads are PDF, JPG/JPEG, PNG, and WebP; up to 10 files per request and 10 MB per file.
- PDFs are parsed for text (up to 50,000 characters) and candidate email/phone facts. Scanned/image-only PDFs are not OCR-processed. Images are stored as business references and may be displayed in a published site's gallery; they are not OCR- or vision-analyzed or sent to Gemini as image input.
- URL research reads static HTML, visible text, supported metadata/Schema.org data, and supported product markup. It does not execute JavaScript. Responses are limited to 2 MB, with at most three redirects; private/reserved IP destinations are rejected. Some sites block automated requests or expose only a JavaScript shell.
- Extracted facts remain candidates until a user reviews them. Conflicts in configured identity/contact fields and same-product prices block generation and publication; other fact types still need human scrutiny. Owner clarification is saved as another candidate; reject incorrect values and verify the confirmed value explicitly.

## Generation, review, and publishing

Generation creates a draft and does not replace a published site. Each generated or edited section is marked as needing review. The editor requires verified fact references and an explicit human confirmation before approval; conflicts block approval. Publishing also requires a verified business name, no unresolved conflicts, non-empty content, and reviewed sections. Unreviewed or unsupported sections are omitted from public rendering. Saving an edit to a published section marks it pending and hides it publicly until review; section regeneration requires unpublishing first.

Legacy sections created before the explicit review flag use a backward-compatible default, but still need verified references to pass current publication/render checks. The application cannot determine whether every sentence is semantically entailed by its cited fields; a person must check each claim against its source and ask the business owner when uncertain.

Published websites are available at `/p/{slug}` only when the business has a verified name, no unresolved conflicts, and at least one safe, reviewed section. A published database status alone does not guarantee a 200 response: the public route fails closed with 404 when these checks fail. Authenticated business and editing workflows enforce ownership; private previews require the owning user.

## Demos

When the configured database contains the published demo records, open:

- Blue Tokai: `http://127.0.0.1:8000/p/blue-tokai-demo`
- Theobroma: `http://127.0.0.1:8000/p/theobroma-demo`

These are database-backed pages, not static routes; a missing or unpublished record, unresolved conflicts, or lack of safe reviewed content can return 404. **Latest local check:** both records are published (seven sections each, business owner ID 1), and both public URLs return HTTP 200 after conflicting candidate price facts were excluded from the demo content. The public sections do not display product prices. Bundled demo photography is excluded until per-image licensing is verified; the public pages use the included theme illustrations instead. Database state can differ between environments, so verify both pages before demonstrating them; do not bypass the review gate.

Normal setup does not run a seeder. **Do not run `DemoBusinessSeeder` against a database containing existing demos:** it reassigns the matching businesses/sites to its demo owner, sets them published, and updates their business fields, verified name fact, and selected sections. Use it only with a disposable database after reviewing its effects.

## Tests and production assets

The PHPUnit configuration uses an in-memory SQLite database and synchronous queues, so tests do not require MySQL or external API credentials:

```sh
php artisan test
vendor/bin/pint --test
npm run build
```

Deployment additionally needs `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, valid database/API credentials, a supervised queue worker, protected upload storage, and a backup/restore plan. The default local file disk is intended for a single application host; configure private shared/object storage before multi-server deployment.
