# Lemun Peel

The Lemun Peel website and agency platform, built as one installable Progressive Web App (PWA):

- **Public website** at `/`: services, approach, client portal pitch, and an inquiry form that feeds **Leads** in the founder dashboard.
- **Client portal** at `/portal`: monthly overview (agreed vs delivered vs remaining), shoot logs, publications per account, approvals, additional requests, and printable monthly reports.
- **Employee workspace** at `/work`: today's tasks, list and board task views, shoot scheduling and mobile shoot logging, assets, and publication/story logging with cross-posting.
- **Founder dashboard** at `/admin`: agency overview and alerts, clients and versioned agreements, team and portal accounts, reviews, client requests, leads and the activity log.

Built from `Lemun_Peel_Web_Development_Brief.pdf` (December 2026). This is **Phase 1 (core operations)** plus parts of Phase 2 (approvals, revision history, requests, reports).

## Stack

Laravel 12 · Inertia 2 · Vue 3 + TypeScript · Tailwind CSS · SQLite (dev) or MySQL/Postgres (production).

## Run locally

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # demo data based on the brief's wireframes (fictional)
composer run dev                # or: php artisan serve + npm run dev
```

Demo accounts (password `password`):

| Role | Email |
| --- | --- |
| Founder | founder@lemunpeel.test |
| Content creator | creator@lemunpeel.test |
| Social media manager | social@lemunpeel.test |
| Client 01 portal | client1@lemunpeel.test |
| Client 02 portal | client2@lemunpeel.test |

Public sign-up is disabled. The founder creates every account under **Team**.

## How the numbers work

All "agreed vs delivered" figures come from `app/Services/DeliverableCounter.php`:

- **Hours**: actual duration of *approved* shoots only. Scheduled time is shown separately.
- **Videos**: unique, approved, original edits. Revisions (`parent_asset_id`) and cross-posts never add to the count.
- **Photos**: delivered count from approved shoots, with no limit applied (unlimited when min and max are both blank).
- **Posts and stories**: every published item counts once under its own account, optionally filtered by format.

Agreements are never edited in place. Each change creates a new version (`AgreementManager`). Every billing period snapshots its targets (`period_targets`), so past months never change. `php artisan periods:renew` runs daily from the scheduler: it closes ended periods, opens new ones, and applies rollover only where the agreement allows it. The founder can adjust a period target, and each adjustment is written to the activity log with a reason.

## Security

- Role middleware (`role:founder|employee|client`) on every area. Employees only reach clients they are assigned to (`User::canAccessClient`).
- Client pages use explicit client-safe serializers (`app/Support/Present.php`). Internal notes, internal feedback and internal-only assets never reach the client.
- Approved shoots are locked for employees. Founder corrections are audited.

## PWA

`public/manifest.webmanifest`, `public/sw.js` and `/offline`. The service worker caches hashed build assets and icons, and falls back to an offline page for navigations. It deliberately **never caches authenticated pages or Inertia data**, so client data does not linger on shared devices. On Chrome, Edge and Android, an "Install" chip appears in the app. On iOS, use Share → Add to Home Screen. Push notifications are not enabled yet.

## Tests

```bash
php artisan test
```

`tests/Feature/AcceptanceTest.php` covers the brief's core acceptance tests: client isolation, a 4-hour approved shoot giving 4/32 used and 28 remaining, cross-posting not duplicating edits, month renewal preserving history and rollover, internal notes never appearing in client views, out-of-scope requests needing approval, and the edit → review → client approval → social media handoff.

## Not built yet

- **Google Calendar sync**: `app/Services/CalendarSync.php` is the seam, and `google_event_id` is stored on tasks and shoots. It needs a Google Cloud OAuth client (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`) and each employee connecting a calendar.
- File uploads: assets are external links (Drive, Dropbox) for now. Protected media storage (S3/R2) comes next.
- Content calendar submissions with versioning, email notifications, server-side PDF generation (reports currently use print → "Save as PDF"), and the financial module.
