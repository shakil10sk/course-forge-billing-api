# Live Demo Runbook

A client-facing walkthrough of the CourseForge billing flow:

> **Signup → Subscribe → Stripe webhook → Invoice email**

The demo is API-only. Drive it from Postman on a screenshare. The 4 calls are pre-built in [`docs/demo_postman_collection.json`](demo_postman_collection.json) — import that file into Postman and run the requests top-to-bottom.

---

## What the client sees

| # | Step | Postman request | What to point out |
|---|------|-----------------|-------------------|
| 0 | Health | `GET /up` | API is reachable |
| 1 | Signup | `POST /api/auth/register` | New user created, Sanctum token returned (auto-cached by the collection) |
| 2a | Attach card | `POST /api/payment-methods` | Stripe SetupIntent flow, test card `pm_card_visa` |
| 2b | Subscribe | `POST /api/subscription` | Real Stripe subscription created on `starter` plan ($19/mo) |
| 3 | Webhook | *(do not click — fires automatically from Stripe)* | `stripe listen` terminal shows `invoice.payment_succeeded` delivered, signature verified, 200 OK |
| 4 | Invoices | `GET /api/invoices` | New invoice now appears in the user's list — same one that was just emailed |

The "wow" moment is the email: tail `storage/logs/laravel.log` in a side terminal during the demo. As soon as step 2b succeeds, the rendered invoice receipt email appears in the log — the client literally watches it land.

---

## One-time setup (do this BEFORE the client joins)

### 1. Set real Stripe test keys in `.env`

Currently `.env.example` ships with placeholders that will fail at step 2a:

```bash
STRIPE_SECRET=sk_test_xxx        # placeholder — replace
STRIPE_WEBHOOK_SECRET=whsec_xxx  # placeholder — replaced in step 4
```

Get a test secret key from **Stripe Dashboard → Developers → API keys** (toggle in top-left set to **Test mode**). Paste it as `STRIPE_SECRET=sk_test_...` and `STRIPE_KEY=pk_test_...`.

### 2. Create Stripe products + prices, link them to plans

The Subscribe step (2b) aborts with *"This plan is not yet linked to a Stripe price ID"* until you do this.

In **test-mode** Stripe Dashboard → https://dashboard.stripe.com/test/products → **+ Add product**:

- **Name:** Starter
- **Pricing:** Recurring · $19.00 USD · Monthly
- Save, then copy the **Price ID** (starts with `price_…`, in the *Pricing* card on the product page)

Add to `.env`:

```bash
STRIPE_PRICE_STARTER=price_1Abc...   # the ID you just copied
# STRIPE_PRICE_PRO=                  # leave blank for the demo (only one price needed)
# STRIPE_PRICE_TEAM=                 # leave blank for the demo
```

> The `plans.stripe_price_id` column has a `UNIQUE` constraint, so you can't reuse the same ID for multiple plans. For the demo only Starter is needed.

Re-seed so the plans table picks up the new env values:

```bash
php artisan config:clear
php artisan db:seed --class=PlansSeeder --force
```

### 3. Install Stripe CLI (one-time, if you don't have it)

```bash
brew install stripe/stripe-cli/stripe
stripe login          # opens a browser to authorize this machine
```

### 4. Start the webhook forwarder + capture the signing secret

In its own terminal, leave this running for the rest of the demo:

```bash
stripe listen --forward-to localhost:8000/api/stripe/webhook
```

It prints:

```
> Ready! Your webhook signing secret is whsec_abcd1234... (^C to quit)
```

Copy the `whsec_...` into `.env` as `STRIPE_WEBHOOK_SECRET`, then:

```bash
php artisan config:clear
```

### 5. Run a queue worker (so emails actually send)

`QUEUE_CONNECTION=database` means email jobs are queued, not run inline. In another terminal:

```bash
php artisan queue:work
```

This terminal becomes the "watch jobs run" view during the demo.

> Alternative: set `QUEUE_CONNECTION=sync` in `.env` (then `php artisan config:clear`) so jobs run inline. Simpler but loses the visual.

### 6. Open four terminals + Postman side-by-side

For the demo screen layout:

| | What's running | What it shows |
|---|---|---|
| Terminal A | `php artisan serve --port=8000` | API request log |
| Terminal B | `stripe listen --forward-to localhost:8000/api/stripe/webhook` | Webhook events arriving from Stripe |
| Terminal C | `php artisan queue:work` | Background jobs (incl. emails) running |
| Terminal D | `tail -f storage/logs/laravel.log` | Rendered email contents |
| Postman | (the demo collection imported) | API client |

### 7. Smoke test before the client joins

Run the full endpoint sweep:

```bash
./scripts/sweep.sh
```

Expected: `PASS: 33    FAIL: 0`. If anything fails, see [Troubleshooting](#troubleshooting). Then run the 6 demo requests in Postman and confirm:

- Step 1 returns a token
- Step 2a returns 200/201 with a payment method
- Step 2b returns 200/201 with a subscription
- Terminal B shows `invoice.payment_succeeded → 200 OK`
- Terminal C shows `App\Jobs\SendInvoiceReceipt` running
- Terminal D shows the invoice receipt email body
- Step 4 lists the new invoice

---

## Running the demo live

1. **Walk through `/docs`** (Scribe) for 30 seconds — show the client the full API surface, then say "let's run a real flow."
2. **Run step 1** — point at the response: `user.id`, `user.email`, `token`.
3. **Run step 2a → 2b** — emphasise that 2b creates the subscription via Stripe (show the Stripe Dashboard's *Customers* tab — the new customer appears).
4. **Switch to Terminal A** — show the webhook event arriving from Stripe.
5. **Switch to Terminal B** — show the invoice email rendered to the log. Read out the invoice number / amount.
6. **Run step 4** — show the same invoice now in the API.
7. *(Optional)* Run `GET /api/invoices/{id}/download` to show the hosted PDF link.

Total time: about 2 minutes once everything is set up.

---

## After deploying to production

Swap the collection variable `baseUrl` from `http://localhost:8000` to your prod URL — the same 6 requests work against prod. The full deploy steps live in [`DEPLOY.md`](DEPLOY.md). The key prod-only differences:

1. Use **live-mode** Stripe keys (`sk_live_…`, `pk_live_…`)
2. Register the webhook endpoint in Stripe Dashboard pointing to `https://<prod-host>/api/stripe/webhook` and put its `whsec_…` in `.env` — no more `stripe listen` needed in prod
3. Switch `MAIL_MAILER` from `log` to a real driver (`smtp` / `ses` / `postmark`) so the client receives actual emails
4. Run `queue:work` as a Forge daemon / systemd service, not a foreground terminal
5. Set `SCRIBE_AUTH_KEY` so `/docs` isn't publicly readable

---

## Troubleshooting

### Step 2a fails with `Invalid API Key provided: sk_test_xxx`

`STRIPE_SECRET` is still the placeholder. Set a real test key in `.env` and `php artisan config:clear`.

### Webhook returns `403 Unable to extract timestamp and signatures from header`

The request hit the webhook URL without a valid `Stripe-Signature` header. Two causes:

- You clicked the **Webhook trigger** request in Postman manually. Don't — that request is included for documentation only. The webhook fires automatically from `stripe listen` after step 2b.
- `stripe listen` isn't running, or `STRIPE_WEBHOOK_SECRET` in `.env` doesn't match the secret printed by `stripe listen`. Restart `stripe listen`, copy the new `whsec_...`, `php artisan config:clear`.

### Step 2b succeeds but no email appears in `laravel.log`

Queue worker isn't running. `SendInvoiceReceipt` was dispatched but nothing is processing it. Either:

- Run `php artisan queue:work` in a separate terminal (recommended for the demo — see Terminal C in §6 above), OR
- Set `QUEUE_CONNECTION=sync` in `.env` and `php artisan config:clear` so jobs run inline.

Verify pending jobs with:

```bash
php artisan tinker --execute="echo DB::table('jobs')->count();"
```

### Step 2b fails with "This plan is not yet linked to a Stripe price ID"

You skipped §2 of setup. Create a Stripe product/price and put the `price_…` ID in `.env` as `STRIPE_PRICE_STARTER`, then `php artisan db:seed --class=PlansSeeder --force`.

### Step 2a fails with `SQLSTATE[23000] UNIQUE constraint failed: plans.stripe_price_id`

You set the same `price_…` ID for multiple plans. The schema requires unique price IDs. Comment out `STRIPE_PRICE_PRO` and `STRIPE_PRICE_TEAM` (leave them blank/null) for the demo, or create distinct prices for each plan.

### Invoice doesn't show up in step 4 even though webhook returned 200

The webhook handler maps Stripe customer ID → local user via `user.stripe_id`. If step 2b didn't complete (no real Stripe subscription was created), the user has no `stripe_id` and `getUserByStripeId` returns `null`, so the invoice is silently skipped. Re-run from step 2a after fixing your Stripe keys.

### `MAIL_MAILER=log` — should I change it for the demo?

No. The log driver is *better* for a screenshare demo because the email is rendered inline where the client can see it. For prod, switch to a real driver (Mailtrap/Postmark/SES).

---

## Files

- [`docs/demo_postman_collection.json`](demo_postman_collection.json) — trim 6-request demo collection (this doc's companion)
- [`docs/postman_collection.json`](postman_collection.json) — full Scribe-generated collection (every endpoint)
- [`docs/openapi.yaml`](openapi.yaml) — OpenAPI spec
- [`docs/architecture.md`](architecture.md) — system design
- [`docs/DEPLOY.md`](DEPLOY.md) — production deployment runbook
- [`scripts/sweep.sh`](../scripts/sweep.sh) — automated test that hits all 33 endpoints and reports pass/fail
