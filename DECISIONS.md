# Technical decisions

## Application and persistence

- Laravel 13 with PHP `^8.3` and Laravel Breeze/Blade provides the web application and session authentication. MySQL is the configured application database; PHPUnit uses isolated in-memory SQLite.
- Businesses, submitted sources, uploaded files, facts, generated sites, and sections are persisted separately so evidence and generated content remain traceable.
- Database-backed sessions, cache, and queue are the `.env.example` defaults. Research, PDF extraction, and Gemini generation are queued work; local development must run `php artisan queue:work`.
- Category selection is a design preference, not evidence that a business offers a particular product or service.

## Evidence and factual safety

- Submitted URLs, extraction results, source metadata, and facts retain source relationships. Website research uses bounded static HTML extraction rather than browser automation.
- Extracted claims are candidates. A user must verify or reject them. Active conflicting values in configured identity/contact fields and prices associated with the same product block generation, section approval, and publication; other fact types still need human scrutiny. Owner clarification is stored as candidate evidence, never verified automatically.
- Gemini receives verified facts (which may include contact values) and a constrained section schema; generation and section regeneration remain drafts. Newly generated or edited sections require a verified field reference and an explicit human review confirmation before publication.
- Fact references identify fields, not individual sentences. The application cannot prove that every generated sentence is semantically supported; the reviewer must compare claims with their sources and consult the business owner when uncertain. Legacy sections without a review flag use a compatibility default, while current public/publish checks still require verified references.

## Integrations and files

- Gemini and Google Custom Search are separate optional integrations. Gemini generation needs `GEMINI_API_KEY`; web search runs only when both `SEARCH_API_KEY` and `SEARCH_ENGINE_ID` are configured. Submitted URLs remain usable without Custom Search.
- Custom Search performs a basic business-name/city query; coverage and failures depend on the configured engine, quota, and API response. It is not a comprehensive search or a substitute for human source review.
- PDF text extraction uses `smalot/pdfparser`, capped at 50,000 characters. There is no OCR for scanned PDFs and no image vision/OCR; images are retained as business references. Uploads are limited to PDF/JPG/JPEG/PNG/WebP, 10 MB per file, and 10 per request.
- Demo photography without documented per-image licensing is excluded from Git; public pages use the included theme illustrations instead. Business-provided gallery images remain supported.
- Files use Laravel's private local disk and application-controlled delivery. This is appropriate for a single host; multi-host deployment needs private shared/object storage. Malware scanning is not currently implemented.

## Access and publishing

- Authenticated business, file, fact-review, edit, preview, and publishing actions check the signed-in user's business ownership. Public pages require a published site and filter out unreviewed content; public image delivery is limited to files associated with that published site's business.
- URL research rejects private/reserved IP destinations and bounds redirects and response size to reduce SSRF and resource-exhaustion risk. Static extraction can still fail when a source blocks requests or requires JavaScript.
- API credentials belong in the untracked `.env`, not source control. Production requires HTTPS, debug disabled, a supervised queue worker, backups, and appropriate storage controls.

## Demo-data caution

Blue Tokai and Theobroma are persisted demo records at `/p/blue-tokai-demo` and `/p/theobroma-demo` when present in the configured database. Public rendering fails closed on unresolved conflicts even if the record remains published. At the latest local validation, both records were published with seven sections each and business owner ID 1; both public URLs returned HTTP 200 after conflicting candidate price facts were excluded from the demo content. The public sections do not display product prices. Database state can differ between environments, so verify both pages before demonstrating them. The regular setup does not seed them.

`DemoBusinessSeeder` is not safe to run casually against an existing database: for matching slugs, it reassigns business/site ownership to its demo owner, sets sites to published, updates business fields, upserts a verified name fact, and overwrites selected sections. Use it only against a disposable database after reviewing the seeder and its effects. No seeder is needed to inspect existing demo URLs.
