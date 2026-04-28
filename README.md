# CourseForge Billing API

A Stripe-billed subscription REST API for a fictional course platform — full subscription lifecycle, idempotent webhooks, dual-metered usage (API calls + AI tokens), invoice PDFs.

> Portfolio project demonstrating senior Laravel + Stripe Cashier work — exactly the kind of API I build for SaaS clients.

## Live Demo

**[demo URL — fill in after deploy]**

- **API root:** `GET /` → service info
- **Docs:** `GET /docs` (Scribe)
- **Postman collection:** `docs/postman_collection.json`

A seeded user is included so you can sign in via Postman without setting up Stripe yourself:

- **Email:** `demo@courseforge.test`
- **Password:** `demo123`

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
3. In the dashboard, create products + monthly recurring prices for **Starter ($19)**, **Pro ($49)**, **Team ($99)**. Copy the `price_xxx` IDs into `database/seeders/PlansSeeder.php`.
4. Re-run `php artisan db:seed --class=PlansSeeder`.
5. Forward webhooks to your local server with the [Stripe CLI](https://stripe.com/docs/stripe-cli):
   ```bash
   stripe login
   stripe listen --forward-to localhost:8000/api/stripe/webhook
   ```
   Copy the `whsec_...` it prints into `STRIPE_WEBHOOK_SECRET`.
6. Trigger a test event:
   ```bash
   stripe trigger invoice.payment_succeeded
   ```

## Deployment

DigitalOcean $6 droplet, nginx + php-fpm, queue worker as a systemd unit, Stripe webhook URL pointed at `/api/stripe/webhook`. Mailer swapped to Postmark in prod. Full notes in `docs/architecture.md`.

## Project Status

WIP — see Issues for the roadmap.
