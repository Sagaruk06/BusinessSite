# Decisions

- Laravel Breeze (Blade) provides first-party session authentication and responsive baseline UI.
- MySQL is the production database. SQLite is enabled only for fast isolated tests.
- Evidence is persisted before derived facts. Candidate facts retain their source and cannot be treated as verified automatically.
- Gemini is called only when `GEMINI_API_KEY` is configured; calls request structured JSON and use verified facts only.
- Web research is optional and requires a configured Google Programmable Search key/engine. Submitted links remain usable without it.
- File storage uses Laravel's local disk initially. Use a private S3-compatible disk before multi-server deployment.
- Background research and generation use Laravel queues. Run `php artisan queue:work` in development/production.
- The two demo pages intentionally show only verified business names and links to official sources; they do not imply endorsement or reproduce business marketing claims.

## Limitations and next steps

- PDF text extraction uses `smalot/pdfparser`; unsupported or malformed PDFs are retained and marked unavailable without fabricated extraction. Add OCR for scanned PDFs in production.
- Candidate facts have explicit verify/reject controls; add bulk review and conflict-resolution guidance for larger teams.
- Add per-template components, thumbnail generation, rate-limit monitoring, malware scanning, and production object storage before launch.
