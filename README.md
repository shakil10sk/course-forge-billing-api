# CourseForge Billing API

> Production-grade Stripe subscription billing for SaaS — built the way I ship for paying clients.

A complete, Stripe-billed subscription REST API. Full lifecycle (signup → trial → paid → upgrade → cancel → refund), idempotent webhooks, dual-metered usage, per-plan rate limiting, invoice PDFs, admin metrics. Hardened, tested, documented, and deployable to a single Linux box.

---

## At a glance

| | |
|---|---|
| **Stack** | Laravel 11 · PHP 8.2+ · Stripe Cashier · Sanctum · MySQL/SQLite |
| **Endpoints** | 33 REST routes — auth, plans, subscriptions, payment methods, invoices, usage, admin, webhooks |
| **Tests** | 9 feature-test files (PHPUnit, `RefreshDatabase`) + automated 33-endpoint live sweep |
| **Webhooks** | 7 Stripe event types — signature-verified, idempotent, queue-backed |
| **Mailables** | 9 transactional emails (welcome, verify, reset, trial × 2, payment × 2, subscription × 2, receipt) |
| **Docs** | Auto-generated Scribe API docs at `/docs` · OpenAPI spec · two Postman collections |
| **Demo** | Screenshare-ready runbook + 6-request Postman flow you can show a client in 2 minutes |

---

## What this demonstrates

If you're evaluating this repo before hiring, here's what you're seeing:

- **A real, working Stripe integration** — not just `cashier->newSubscription(...)` and stop. The full surface: setup intents, payment methods, prorated swaps, coupons, trials, cancel-at-period-end, resume, refunds, hosted invoice URLs, PDF fallback.
- **Webhook handling that survives production** — every Stripe event is signature-verified by middleware, recorded in `webhook_events` for replay/debugging, and processed idempotently so duplicates from Stripe's retry mechanism are no-ops.
- **Multi-tenancy you can't accidentally bypass** — global scopes auto-filter every per-user query to `auth()->id()` and auto-fill `user_id` on writes. Webhook handlers explicitly opt out with `withoutGlobalScopes()`.
- **Usage metering + rate limiting wired to subscription plans** — API calls and AI tokens tracked per user, calendar-month buckets, 429 with `Retry-After` when over limit, standard `X-RateLimit-*` headers on every response.
- **Operational maturity** — queue worker, cached config in prod, HTTPS-only webhook signing, `.env.production.example` template, deploy runbook for Laravel Forge, automated endpoint sweep that runs against any environment.

This is the kind of code I'd ship to your repo as the foundation of your SaaS. If your project needs Stripe billing done correctly, the work below is the standard.

---

## Live preview

Once deployed, the client can interact with the API through any of these:

| Surface | URL | What it's for |
|---|---|---|
| API root | `https://<host>/` | Service info, links |
| Interactive docs | `https://<host>/docs` | Browsable Scribe docs with try-it-out |
| OpenAPI spec | `https://<host>/docs.openapi` | Importable into Insomnia, Stoplight, etc. |
| Postman (full) | [`docs/postman_collection.json`](docs/postman_collection.json) | Every endpoint pre-built |
| Postman (demo) | [`docs/demo_postman_collection.json`](docs/demo_postman_collection.json) | 6-request flow: signup → subscribe → webhook → invoice email |
| Demo runbook | [`docs/DEMO.md`](docs/DEMO.md) | Step-by-step screenshare script |
| Deploy runbook | [`docs/DEPLOY.md`](docs/DEPLOY.md) | Production deploy from zero |

---

## Architecture at a glance

```
                            ┌─────────────────────────────────┐
                            │         Stripe (test/live)      │
                            └──────────┬───────┬──────────────┘
                                       │       │
                       inbound events  │       │  outbound (subs, charges, refunds)
                       (signed)        │       │
                                       ▼       │
┌──────────┐      HTTPS         ┌─────────────────────────┐         ┌─────────────────┐
│  Client  │ ─── Bearer ──────▶ │   Laravel API (php-fpm) │ ──────▶ │  Cashier / Stripe │
│ (Postman │                    │   ────────────────────  │         │   PHP SDK         │
│  / curl) │ ◀───── JSON ────── │   33 routes, Sanctum    │         └─────────────────┘
└──────────┘                    │   middleware stack:     │
                                │   - VerifyWebhookSig    │
                                │   - TrackApiUsage       │
                                │   - ApplyPlanRateLimit  │         ┌─────────────────┐
                                │   - EnforcePlanLimit    │ ──────▶ │   Mail driver   │
                                │   - EnsureUserIsAdmin   │         │ (smtp/ses/log)  │
                                └────────────┬────────────┘         └─────────────────┘
                                             │
                              dispatches      │           writes/reads
                                             ▼
                                    ┌──────────────────┐         ┌──────────────────┐
                                    │  Queue worker    │ ──────▶ │   Database       │
                                    │  (jobs, emails)  │         │   users,         │
                                    └──────────────────┘         │   subscriptions, │
                                                                 │   invoices,      │
                                                                 │   webhook_events,│
                                                                 │   usage_records  │
                                                                 └──────────────────┘
```

Detailed design notes — multi-tenancy, idempotency, metering trade-offs, auth model — live in [`docs/architecture.md`](docs/architecture.md).

---

## Capabilities

Grouped by domain. Every item has a real endpoint, a controller, validated request rules, and a feature test.

### Auth & profile
- Sanctum personal access tokens, named per device, deduped on re-login
- Register, login, logout, refresh, password forgot/reset, email verify (signed URL), email resend
- Profile read / update / delete
- Login throttle to prevent credential stuffing; refresh rotates the token (old one invalidated)

### Plans & subscriptions
- Public plan listing (Free Trial 14 days · Starter $19 · Pro $49 · Team $99 — pulled from DB, linked to Stripe price IDs)
- Subscribe with optional trial + coupon, attach payment method via SetupIntent
- Prorated swap (upgrade or downgrade), cancel at period end, immediate cancel, resume during grace period
- Apply coupon to existing subscription
- Active / on-trial / on-grace flags exposed via `GET /api/subscription`

### Payment methods
- List, attach, detach (with guard against detaching the only PM on an active sub)
- SetupIntent endpoint for client-side Stripe Elements integration

### Invoices
- Local mirror synced from Stripe via `invoice.paid` / `invoice.payment_succeeded` webhooks
- List (paginated), show, PDF download (Stripe-hosted URL when available, dompdf fallback otherwise)
- `invoices:sync` artisan command to backfill from Stripe

### Webhooks (signed + idempotent)
- `invoice.paid` · `invoice.payment_succeeded` — creates local invoice, dispatches receipt email
- `invoice.payment_failed` — dispatches dunning notification
- `customer.subscription.updated` — sync state, detect trial → paid conversion
- `customer.subscription.deleted` — dispatch cancellation email
- `customer.subscription.trial_will_end` — dispatch reminder
- `charge.refunded` — log + invoice mirror refresh

### Usage metering & rate limiting
- Two metrics: `api_call` (auto-incremented by middleware) and `ai_tokens` (recorded explicitly by AI-using endpoints)
- Per-plan caps return 429 with `Retry-After`
- Per-plan rate budget: Free 60 rpm · Starter 120 · Pro 600 · Team 1800 — applied via middleware
- `X-RateLimit-Limit` / `Remaining` / `Reset` headers on every metered response

### Admin
- List users with subscription state
- Per-user detail with recent invoices
- MRR / ARR / churn / trial-conversion / 30-day revenue metrics
- Issue refund (creates Stripe refund + updates local invoice + writes audit log)

### Notifications
9 mailables, all queued: Welcome · VerifyEmail · ResetPassword · TrialEndingSoon · TrialEnded · PaymentFailed · InvoiceReceipt · SubscriptionCanceled · PlanChanged. Custom slate/amber HTML theme — see `resources/views/emails/`.

---

## Quick start

```bash
git clone https://github.com/shakil10sk/course-forge-billing-api.git
cd course-forge-billing-api

composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed       # seeds plans + admin/demo fixture users (local only)
```

Add Stripe test keys to `.env` (see [Stripe setup](#stripe-setup)), then in three terminals:

```bash
php artisan serve                                                 # terminal 1
php artisan queue:work                                            # terminal 2 — emails + jobs
stripe listen --forward-to localhost:8000/api/stripe/webhook      # terminal 3 — webhook bridge
```

Verify everything works:

```bash
./scripts/sweep.sh
# expected: PASS: 33    FAIL: 0
```

Local fixture users (do **not** run the default seeder in production):

| Email | Password | Role |
|---|---|---|
| `admin@courseforge.test` | `admin123` | admin |
| `demo@courseforge.test` | `demo123` | user |

---

## Stripe setup

1. Create a Stripe account, leave the dashboard toggle on **Test mode**.
2. Copy keys from https://dashboard.stripe.com/test/apikeys into `.env`:
   ```
   STRIPE_KEY=pk_test_...
   STRIPE_SECRET=sk_test_...
   ```
3. Create a recurring monthly product/price for **Starter ($19)** at https://dashboard.stripe.com/test/products. Copy its `price_…` ID into `.env` as `STRIPE_PRICE_STARTER`. Repeat for Pro/Team if you need all four tiers — **the schema's UNIQUE constraint forbids reusing one ID across plans**.
4. `php artisan config:clear && php artisan db:seed --class=PlansSeeder --force`
5. Forward webhooks to localhost with the [Stripe CLI](https://stripe.com/docs/stripe-cli):
   ```
   stripe login
   stripe listen --forward-to localhost:8000/api/stripe/webhook
   ```
   Copy the `whsec_…` it prints into `STRIPE_WEBHOOK_SECRET`, then `php artisan config:clear`.
6. Trigger a test event end-to-end:
   ```
   stripe trigger invoice.payment_succeeded
   ```

---

## Verifying the API

### Automated endpoint sweep

```bash
./scripts/sweep.sh                                # against http://localhost:8000
BASE=https://billing.example.com ./scripts/sweep.sh   # against any deploy
```

The script registers a fresh user, logs in as admin and demo fixtures, runs the full happy path, hits every protected/admin endpoint with the right auth, asserts negative cases (401 for missing token, 403 for non-admin, 422 for bad input, 402 for unsubscribed users hitting plan-gated endpoints, 403 for unsigned webhooks), and reports `PASS: 33    FAIL: 0`.

### PHPUnit feature tests

```bash
php artisan test
```

Covers auth flows, plan listing, profile CRUD, subscription lifecycle, webhook handling, usage metering, invoices, and admin metrics. All tests use `RefreshDatabase` against an in-memory SQLite, so they're fast and isolated.

---

## Production deployment

Full runbook in [`docs/DEPLOY.md`](docs/DEPLOY.md). The short version:

1. Push to GitHub, connect the repo in Laravel Forge
2. Provision a site at `billing.<your-domain>`, enable Let's Encrypt
3. SSH in: `cp .env.production.example .env`, fill the `CHANGE_ME` values
4. `composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan db:seed --class=PlansSeeder --force`
5. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
6. Add a Forge daemon for `php artisan queue:work --sleep=3 --tries=3`
7. Register the live webhook endpoint in Stripe Dashboard (`/api/stripe/webhook`), copy its `whsec_…` into `.env`
8. From your laptop: `BASE=https://billing.<your-domain> ./scripts/sweep.sh` — must report `PASS: 33`

A starter [`.env.production.example`](.env.production.example) template ships in the repo root.

---

## Reading this codebase

If you're a CTO or senior developer evaluating this repo, here's the suggested order:

| # | File | What you learn |
|---|---|---|
| 1 | [`README.md`](README.md) | This file — orientation |
| 2 | [`docs/architecture.md`](docs/architecture.md) | Why I made the architectural calls I did |
| 3 | [`routes/api.php`](routes/api.php) | The complete URL surface — short and grouped |
| 4 | [`app/Http/Controllers/Api/StripeWebhookController.php`](app/Http/Controllers/Api/StripeWebhookController.php) | Idempotency pattern + business reactions to Stripe events |
| 5 | [`app/Http/Controllers/Api/SubscriptionController.php`](app/Http/Controllers/Api/SubscriptionController.php) | Subscribe/swap/cancel/resume with proper Stripe error handling |
| 6 | [`app/Models/Concerns/BelongsToUser.php`](app/Models/Concerns/BelongsToUser.php) + `app/Models/Scopes/BelongsToUserScope.php` | Multi-tenancy enforcement |
| 7 | [`app/Http/Middleware/`](app/Http/Middleware/) | Custom middleware: usage tracking, plan-based rate limiting, plan-gated endpoints, admin gate |
| 8 | [`tests/Feature/`](tests/Feature/) | What the API guarantees in behavioral terms |
| 9 | [`scripts/sweep.sh`](scripts/sweep.sh) | Black-box verification against any environment |

---

## Tech-stack rationale

- **Laravel 11 + Sanctum** — boring, productive, and the ecosystem (Cashier, Scribe, Pint, Forge) saves weeks of boilerplate. Sanctum tokens beat sessions for an API: no CSRF dance, easy to revoke per-device.
- **Cashier over hand-rolled Stripe** — Cashier wraps the Stripe SDK with sane defaults (idempotency keys, customer-on-user trait, signature middleware, billable interface). Custom logic still goes where I want it; Cashier just removes the friction.
- **SQLite local, MySQL/Postgres prod** — SQLite makes cloning + running tests instant. The migrations are RDBMS-agnostic so the only env change is `DB_CONNECTION`.
- **Database queue local, Redis queue prod** — database queue has zero infra; Redis is faster and supports proper failure semantics. `.env.production.example` defaults to Redis.
- **No service / repository layer** — for an API of this size, indirection costs more than it buys. Logic lives in fat models + thin controllers, with Jobs for async work. If a controller method gets uncomfortable, it gets pulled onto the model. See `docs/architecture.md` for the full reasoning.
- **Scribe for docs** — generated from controller PHPDoc, validation rules, and route definitions. Keeps the docs honest because they break when the code does.

---

## Repository layout

```
app/
  Http/
    Controllers/Api/      ← 12 controllers, one per resource
    Middleware/           ← 4 custom middleware
    Requests/             ← FormRequests for validation
  Jobs/                   ← 5 queueable jobs (emails, async work)
  Mail/                   ← 7 Mailables (custom slate/amber HTML theme)
  Models/                 ← Eloquent models + Concerns + Scopes
  Notifications/          ← 2 channel-aware notifications (verify, reset)
  Enums/                  ← PlanSlug, PlanInterval, InvoiceStatus, UsageMetric
config/                   ← stock + cashier overrides
database/
  migrations/             ← 15 migrations
  seeders/                ← PlansSeeder + DatabaseSeeder (local fixtures)
docs/
  architecture.md         ← design notes
  DEMO.md                 ← client demo runbook
  DEPLOY.md               ← production deploy runbook
  demo_postman_collection.json
  postman_collection.json
  openapi.yaml
resources/views/emails/   ← Blade templates for the 9 mailables
routes/
  api.php                 ← every API route, grouped
scripts/
  sweep.sh                ← 33-endpoint live sweep
tests/Feature/            ← PHPUnit feature tests
.env.example              ← local dev template
.env.production.example   ← production template (CHANGE_ME placeholders)
```

---

## What this codebase intentionally does NOT include

Honest notes for evaluators, so you know what you're getting and what you're not:

- **No frontend.** This is API-only. The "UI" is Postman, the Scribe `/docs` page, and the deploy/demo runbooks. A real client integration would have a Next.js or Inertia frontend doing Stripe Elements for card collection, plus dashboards.
- **No multi-currency.** USD is hardcoded via `CASHIER_CURRENCY`. Multi-currency means per-region price IDs and a customer-currency lookup — straightforward but out of scope here.
- **No team/workspace billing.** All subscriptions are user-owned. Workspaces (one billing account, many seats) is a known follow-on; the schema is clean to extend (`team_id` column on subscriptions, swap the global scope).
- **Calendar-month usage buckets, not Stripe-cycle.** See `docs/architecture.md` for the trade-off and how to fix it properly.

These are scope choices, not gaps in execution. Each one is a multi-day expansion I'd do for your project once we agree on requirements.

---

## License

MIT — use this codebase as a reference, fork it, or hire me to adapt it to your stack.

---

## Built by

**Shakil** — freelance senior backend developer, focused on Laravel + Stripe SaaS work.

If your SaaS needs Stripe billing built right, [open an issue](https://github.com/shakil10sk/course-forge-billing-api/issues/new) or reach out directly. The work in this repo is the standard you'd get on your project.
