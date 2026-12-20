# Docsys — Document Management System

## Requirements
- PHP 8.2+ (with `pdo_pgsql` or `pdo_sqlite`, `zip`, `mbstring`, `openssl`)
- Composer, Node.js & npm
- PostgreSQL (recommended for production) or SQLite (local/testing)
- Optional: `pdftotext` / Tesseract OCR / ConvertAPI / PDF.co keys for OCR & Office conversion

## Setup
```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan storage:link
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder
# Optional UAT demo data:
php artisan db:seed --class=UatDemoSeeder
# Optional legacy data backfill:
php artisan docsys:backfill
```

## Key Environment Variables
- `APP_NAME=Docsys`
- `DB_CONNECTION=pgsql` (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
- `CONVERTAPI_SECRET` (optional, Office/JPG conversion)
- `PDFCO_API_KEY` & `PDFCO_BASE_URL` (optional, PDF e-sign/OCR)
- `QUEUE_CONNECTION=database` (run `php artisan queue:work` for async preview/OCR jobs)

## Scheduled Tasks & Queue
- Queue worker: `php artisan queue:work`
- Retention policy: `php artisan docsys:process-retention` (supports `--dry-run`)

## REST API (`/api/v1`)
- `GET /api/v1/health` — public health check
- `GET /api/v1/files` — requires `Authorization: Bearer <token>` with scope `files.read`
- `GET /api/v1/folders` — requires `Authorization: Bearer <token>` with scope `folders.read`

## Testing & Build
```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test
npm run build
```

## Release Checklist
1. Backup database and `storage/app/public`.
2. Run `php artisan migrate --force` and `php artisan docsys:backfill`.
3. Run `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
4. Restart queue workers (`php artisan queue:restart`).
5. Monitor `storage/logs/laravel.log` and failed jobs (`php artisan queue:failed`).
6. Rollback plan: restore DB snapshot and revert application release.
