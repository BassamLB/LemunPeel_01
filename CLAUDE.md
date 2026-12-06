# Lemun Peel – working notes

- Laravel 12 + Inertia + Vue 3 (TS) + Tailwind 3. Pages in `resources/js/pages/{admin,work,portal}`, shared UI in `resources/js/components/lp`.
- Never serialize models straight to client portal pages; use `App\Support\Present` (client-safe by default).
- Counting logic lives only in `App\Services\DeliverableCounter`. Agreements are versioned through `AgreementManager`, and periods are created by `PeriodManager`.
- Run `php artisan test` and `npx vue-tsc --noEmit` before pushing.
