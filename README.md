# CourseForge Billing API

A Stripe-billed subscription REST API for a fictional course platform — full subscription lifecycle, idempotent webhooks, dual-metered usage (API calls + AI tokens), invoice PDFs.

> Portfolio project demonstrating senior Laravel + Stripe Cashier work — exactly the kind of API I build for SaaS clients.

## Live Demo

**[demo URL — fill in after deploy]**

- **API root:** `GET /` → service info
- **Docs:** `GET /docs` (Scribe)
- **Postman collection (full):** `docs/postman_collection.json` — every endpoint
- **Postman collection (client demo):** `docs/demo_postman_collection.json` — trim 6-request flow: signup → subscribe → webhook → invoice email
- **Demo runbook:** [`docs/DEMO.md`](docs/DEMO.md) — step-by-step script for screensharing the live demo to a client
- **Production deploy guide:** [`docs/DEPLOY.md`](docs/DEPLOY.md) — Forge / Linux server runbook
- **Endpoint sweep:** [`scripts/sweep.sh`](scripts/sweep.sh) — `BASE=… ./scripts/sweep.sh` hits all 33 routes and reports pass/fail

Seeded fixtures (local dev only — do **not** seed the default `DatabaseSeeder` in prod):

| Email | Password | Role |
|---|---|---|
| `admin@courseforge.test` | `admin123` | admin |
| `demo@courseforge.test` | `demo123` | user |

## Features

- **Auth** — Sanctum personal access tokens; register, login, logout, refresh, password reset, email verification, profile CRUD
- **Plans** — public listing of Free trial / Starter / Pro / Team tiers backed by real Stripe price IDs
- **Subscriptions** — subscribe with 14-day trial, swap (prorated upgrade / downgrade), cancel at period end, cancel immediately, resume, attach/detach payment methods, apply coupons
- **Stripe webhooks** — `invoice.paid`, `invoice.payment_failed`, `customer.subscription.updated|deleted|trial_will_end`, `charge.refunded` — all signature-verified and idempotent (duplicate event IDs are no-ops)
- **Dual usage metering** — API calls and AI tokens tracked per user per period; over-limit returns 429 with `Retry-After`
- **Invoices** — local mirror synced via webhook, list/show, PDF download (Stripe-hosted PDF or local dompdf fallback)
- **Notifications** — 11 mailables: welcome, verify, password reset, trial ending/ended, payment ok/failed, sub canceled/renewed, plan changed, invoice receipt
- **Per-plan rate limiting** — Free 60 rpm, Starter 120, Pro 600, Team 1800; standard `X-RateLimit-*` headers
- **Admin** — list users, MRR/ARR/churn metrics, issue refunds

## Tech Stack

| Layer | Choice |
| --- | --- |
| Backend | Laravel 11, PHP 8.2+ |
| Auth | Laravel Sanctum (personal access tokens) |
| Billing | Laravel Cashier (Stripe) |
| PDF | barryvdh/laravel-dompdf |
| Docs | knuckleswtf/scribe |
| DB | SQLite (local), MySQL/Postgres (prod) |
| Queue | database driver |
| Tests | PHPUnit (feature tests, RefreshDatabase) |

## Local Development

```bash
git clone <repo>
cd courseforge-billing-api

composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

Add your Stripe test keys to `.env` (see [Stripe setup](#stripe-setup) below), then start the server + queue:

```bash
php artisan serve
php artisan queue:work
```

Run the test suite:

```bash
php artisan test
```

> **Note on PHP 8.5:** if you're running PHP 8.5, Laravel 11's stock `config/database.php` triggers a `PDO::MYSQL_ATTR_SSL_CA` deprecation that PHPUnit 11 surfaces as "DEPR" warnings. The tests still pass — assertion counts are correct. Production deployments on PHP 8.2/8.3/8.4 don't show this. Will be resolved when Laravel ships its 8.5-compatible config patch.

## Stripe Setup

1. Create a free Stripe account, switch to **Test mode**.
2. Copy your test keys into `.env`:
   ```
   STRIPE_KEY=pk_test_...
   STRIPE_SECRET=sk_test_...
   ```
3. In the dashboard, create a recurring monthly product/price for **Starter ($19)** at https://dashboard.stripe.com/test/products. Copy its `price_…` ID into `.env` as `STRIPE_PRICE_STARTER`.
4. Re-seed: `php artisan config:clear && php artisan db:seed --class=PlansSeeder --force`. (For Pro/Team to work too, create distinct prices and set `STRIPE_PRICE_PRO` / `STRIPE_PRICE_TEAM` — the schema's UNIQUE constraint forbids reusing one ID across plans.)
5. Forward webhooks to your local server with the [Stripe CLI](https://stripe.com/docs/stripe-cli):
   ```bash
   stripe login
   stripe listen --forward-to localhost:8000/api/stripe/webhook
   ```
   Copy the `whsec_...` it prints into `STRIPE_WEBHOOK_SECRET`, then `php artisan config:clear`.
6. Trigger a test event:
   ```bash
   stripe trigger invoice.payment_succeeded
   ```

## Verifying Everything Works

```bash
./scripts/sweep.sh
```

Hits all 33 endpoints with appropriate auth + bodies and reports `PASS: 33 FAIL: 0`. Set `BASE=https://your-prod-host` to run against production.

## Deployment

See [`docs/DEPLOY.md`](docs/DEPLOY.md) for a full runbook covering Laravel Forge setup, live Stripe configuration, queue worker daemon, and webhook endpoint registration.

A starter `.env.production.example` template is included in the repo root.
