# Thalassemia Screening Management System

Laravel 12 staff-only API for premarital thalassemia screening. The current scope includes registration, finance, laboratory, reports, management statistics and audit history. This is a refactored development version, not a production-approved release.

## Requirements

- PHP 8.2 or compatible newer version, Composer, and Laravel-required PHP extensions (including PDO SQLite, mbstring, DOM/XML and OpenSSL).
- SQLite for local development and automated tests. The API does not require Node.js, Apache or MySQL for local testing.

## Local installation (Windows CMD)

Extract into a **new** directory, e.g. `C:\xampp\htdocs\thalassemia-system-refactored`. Do not overwrite the existing project or database. Open CMD in the new folder:

```cmd
composer install
if not exist .env copy .env.example .env
php artisan key:generate
if not exist database\database.sqlite type nul > database\database.sqlite
php artisan config:clear
php artisan migrate
php artisan db:seed --class=StaffSeeder
php artisan serve --port=8001
```

Use `DB_CONNECTION=sqlite` in `.env`; leave `DB_DATABASE` unset to use the new project's `database/database.sqlite`. `APP_ENV=local` is required for demo seeding. Check that there are no shell DB overrides pointing at the original database. Generate an app key only for a new environment, never replace a deployed key. The new instance is available at `http://127.0.0.1:8001/api/test`. Use port 8000 instead if the original server is stopped.

Demo staff emails: `registration@thalassemia.test`, `finance@thalassemia.test`, `laboratory@thalassemia.test`, `management@thalassemia.test`. The local-only `StaffSeeder` supplies password `Test@123456` for testing. Do not deploy these accounts, reuse the demo password or share tokens. Production requires a separate approved account provisioning policy.

## API workflow

`pending_payment` → `payment_confirmed` → `approved` → `lab_accepted` → `results_ready` → `completed`.

Registration can hold a request before laboratory acceptance and resume it to the previous state. The fee remains 20 ILS, bank transfer only. Finance confirms payment; receipt generation remains external. Laboratory acceptance, sample collection, draft results, finalization and report issuance are separate operations. Reports are JSON, not PDFs or signed immutable snapshots.

For API clients send `Accept: application/json`, `Content-Type: application/json` for JSON bodies, and `Authorization: Bearer <token>` for protected routes. Get a token from `POST /api/login` with email and password. `POST /api/logout` revokes the current bearer token.

```cmd
php artisan route:list --path=api -v
```

### Laboratory default

`config/laboratory.php` contains the permitted test items. Its first item is the default, currently `Thalassemia`. With a single item, clients can omit `test_item`:

```json
{"results":[{"result":"negative"}]}
```

Send to `POST /api/requests/{id}/results` after sample collection, using a laboratory token. A draft can have a null result; finalization requires complete non-null results. Saving a new draft replaces the preceding draft. If more than one item is configured, the name is mandatory for every submitted item. This adds selectable result items only, not independent test orders, pricing, or clinically validated new assays. Run `php artisan config:clear` after editing the list. Existing stored results are not rewritten.

### Filters

Management requests: `status`, `search` (exact request number or national ID), `from`, `to`. Audit logs: `request_id`, `patient_id`, `user_id`, `action`, `from`, `to`. Dashboard: `from`, `to`. Dates are `YYYY-MM-DD`, inclusive, on the relevant record's `created_at`. Dashboard payments and results refer to the cohort of requests created in the selected period, not payment/issuance dates. Positive/negative counts are result items, not unique patients. List endpoints return 20 items per page. Management and audit pagination retain validated filters.

## Automated tests (isolated)

```cmd
php artisan config:clear
php artisan test
```

The supplied `phpunit.xml` forces a separate in-memory SQLite database. `tests/TestCase.php` rejects an unsafe persistent DB configuration before `RefreshDatabase` can run. Never change test configuration to point to a real database. Tests generate synthetic patient data only. See `REFACTORING.md` for the review record, limitations and manual checks.

## Before institutional deployment

Complete automated and manual acceptance tests, approve clinical interpretation/printing with the laboratory, implement user administration and token/session policies, decide integration with institutional records and finance, review least-privilege access, configure TLS and production error handling (`APP_DEBUG=false`), define backup/restore and audit retention, and test concurrency with the chosen production database. No production data is included in this package.
