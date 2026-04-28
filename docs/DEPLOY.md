# Production Deployment

Step-by-step runbook for deploying CourseForge Billing API to a Laravel Forge–style server. The example uses the project's existing server (`forge@174.138.35.163`); replace the hostname and domain wherever you see `CHANGE_ME`.

> **Before you start:** decide a public hostname (e.g. `billing.voicenimble.com`). Stripe needs a real HTTPS URL — `localhost` or IP will not work for live webhooks.

---

## 1. Server prerequisites

The Forge server should already have PHP ≥ 8.2, Composer, MySQL/MariaDB, and Nginx. Verify:

```bash
ssh forge@174.138.35.163 'php -v && composer --version && mysql --version && nginx -v'
```

If Redis is not installed and you want to use `QUEUE_CONNECTION=redis` (recommended), install it:

```bash
ssh forge@174.138.35.163 'sudo apt-get update && sudo apt-get install -y redis-server && sudo systemctl enable --now redis-server'
```

---

## 2. Provision the site in Forge

In the Laravel Forge dashboard for `174.138.35.163`:

1. **Create site** → root domain `billing.CHANGE_ME.example.com`, web directory `/public`, PHP version 8.2+
2. **Repository** → push this project to GitHub (see §10) and connect it
3. **SSL** → "Let's Encrypt" → activate
4. **Database** → create `courseforge_prod` with a dedicated user
5. **Daemons** → add `php /home/forge/billing.CHANGE_ME.example.com/artisan queue:work --sleep=3 --tries=3 --max-time=3600` (worker)

---

## 3. First-time deploy

SSH in and complete the bootstrap:

```bash
ssh forge@174.138.35.163
cd /home/forge/billing.CHANGE_ME.example.com

# 3.1 install dependencies (no dev, optimized autoloader)
composer install --no-dev --optimize-autoloader

# 3.2 fill .env from the production template
cp .env.production.example .env
nano .env                     # fill every CHANGE_ME — see §4 below
php artisan key:generate      # writes APP_KEY into .env

# 3.3 cache config + routes + views
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 3.4 run migrations
php artisan migrate --force

# 3.5 seed plans (only the rows, not the demo users — see §5)
php artisan db:seed --class=PlansSeeder --force

# 3.6 fix storage permissions (Forge usually does this automatically)
chmod -R ug+rw storage bootstrap/cache
```

---

## 4. Configure `.env` — what each value needs

Open `.env` and replace every `CHANGE_ME` with a real value:

| Key | Where to get it |
|---|---|
| `APP_URL` | Your public HTTPS URL, e.g. `https://billing.example.com` |
| `APP_KEY` | Run `php artisan key:generate` |
| `DB_*` | The credentials Forge created for the `courseforge_prod` database |
| `REDIS_PASSWORD` | The password you set in `/etc/redis/redis.conf` (`requirepass …`) |
| `MAIL_*` | SMTP credentials from Mailgun / Postmark / SES — `MAIL_FROM_ADDRESS` must be on a domain you've verified |
| `STRIPE_KEY` / `STRIPE_SECRET` | https://dashboard.stripe.com/apikeys with **Test mode toggle OFF** (live mode) |
| `STRIPE_WEBHOOK_SECRET` | See §6 — get this after creating the live webhook endpoint |
| `STRIPE_PRICE_STARTER` / `_PRO` / `_TEAM` | See §7 — create live products + prices in Stripe Dashboard |
| `SCRIBE_AUTH_KEY` | Any long random string — required to view `/docs` in prod |

After every `.env` change run:

```bash
php artisan config:clear && php artisan config:cache
sudo systemctl reload php8.2-fpm     # adjust to your PHP version
```

---

## 5. Seeding in production

`php artisan db:seed --class=PlansSeeder --force` is **safe to run** — it `updateOrCreate`s the four plans (`free_trial`, `starter`, `pro`, `team`) by slug. Run it again any time you change a plan's price/limits.

**Do NOT run** `php artisan db:seed --force` (the default `DatabaseSeeder`) in prod — it creates demo users `admin@courseforge.test` / `admin123` and `demo@courseforge.test` / `demo123`. Those are for local development only.

If you want a real first admin, create one over tinker:

```bash
php artisan tinker --execute="
  \App\Models\User::create([
    'name' => 'Your Name',
    'email' => 'you@example.com',
    'password' => Hash::make('CHANGE_ME_strong_password'),
    'role' => 'admin',
    'email_verified_at' => now(),
  ])->id;
"
```

---

## 6. Register the Stripe webhook endpoint

In the **live mode** Stripe Dashboard:

1. Go to https://dashboard.stripe.com/webhooks → **+ Add endpoint**
2. **Endpoint URL:** `https://billing.CHANGE_ME.example.com/api/stripe/webhook`
3. **Events to send** — select these (everything the controller actually handles):
   - `invoice.paid`
   - `invoice.payment_succeeded`
   - `invoice.payment_failed`
   - `customer.subscription.created`
   - `customer.subscription.updated`
   - `customer.subscription.deleted`
   - `customer.subscription.trial_will_end`
   - `charge.refunded`
4. Click **Add endpoint**, then **Reveal** the signing secret (`whsec_…`) and paste it into `.env` as `STRIPE_WEBHOOK_SECRET`. Re-cache config.

You can verify the integration by clicking **Send test webhook** in the dashboard — your handler should return 200.

---

## 7. Create live Stripe products + prices

In live-mode Dashboard → https://dashboard.stripe.com/products → **+ Add product** for each tier:

| Plan | Price | Interval | Trial |
|---|---|---|---|
| Starter | $19.00 USD | Monthly | 0 days |
| Pro | $49.00 USD | Monthly | 0 days |
| Team | $99.00 USD | Monthly | 0 days |

After saving each product, copy its **Price ID** (`price_…`, NOT the product ID) and put it in `.env` under `STRIPE_PRICE_STARTER` / `_PRO` / `_TEAM`. Then re-seed plans:

```bash
php artisan config:clear
php artisan db:seed --class=PlansSeeder --force
```

The `free_trial` plan stays at `stripe_price_id=null` — it's handled in code (no Stripe charge needed during trial).

---

## 8. Smoke test in production

From your laptop:

```bash
BASE=https://billing.CHANGE_ME.example.com ./scripts/sweep.sh
```

This hits all 33 endpoints and reports pass/fail. The webhook signature gate test will pass because no signature → 403, exactly what you want.

To test a real payment end-to-end with a live card, use the demo Postman collection (`docs/demo_postman_collection.json`):

1. Edit collection variable `baseUrl` → your prod HTTPS URL
2. Run **1. Signup** with a real email you can check
3. Run **2a. Attach payment method** with a *real* card token from Stripe.js (you'll need a real card to be charged — start with $0.50 or a coupon)
4. Run **2b. Subscribe** → real money moves
5. Refund from Stripe Dashboard if you used a real card for testing

---

## 9. Subsequent deploys

In Forge, set up auto-deploy from your GitHub default branch with this script:

```bash
cd $FORGE_SITE_PATH
git pull origin main
$FORGE_COMPOSER install --no-dev --optimize-autoloader
$FORGE_PHP artisan migrate --force
$FORGE_PHP artisan config:cache
$FORGE_PHP artisan route:cache
$FORGE_PHP artisan view:cache
$FORGE_PHP artisan queue:restart
sudo -S service php$FORGE_PHP_VERSION-fpm reload
```

The `queue:restart` line is critical — workers cache code in memory and won't pick up your new code without it.

---

## 10. Pushing the project to GitHub

The project is not yet a git remote. Quick path:

```bash
cd "/Users/luminous/Documents/Projects/untitled folder/courseforge-billing-api"
git init                              # if not already
git add .
git commit -m "Initial commit — production-ready"
gh repo create courseforge-billing-api --private --source=. --push
```

⚠️ Before pushing, double-check **`.env` is in `.gitignore`** (it is) and **never contains real secrets when committed**. The repo's `.env.example` has placeholder values, that's fine. Real secrets live only on the prod server.

---

## 11. What to give the client

Share these three things:

1. **The live URL** — `https://billing.CHANGE_ME.example.com`
2. **The demo Postman collection** — `docs/demo_postman_collection.json`. Tell them to import it into Postman, change the `baseUrl` variable to your live URL, and run requests 1 → 2a → 2b → 4. Step 3 (webhook trigger) is documentation only.
3. **The interactive API docs** — `https://billing.CHANGE_ME.example.com/docs`. If you set `SCRIBE_AUTH_KEY`, share the URL like `https://billing.example.com/docs?auth_key=<your-key>`.

For a guided walkthrough, see [`DEMO.md`](DEMO.md).

---

## 12. Common production gotchas

| Symptom | Fix |
|---|---|
| `502 Bad Gateway` after deploy | `sudo systemctl restart php8.2-fpm` (or your PHP-FPM version) |
| Emails not arriving | Verify SPF/DKIM/DMARC records for the sending domain in your mail provider |
| Stripe webhook returns 403 in prod | `STRIPE_WEBHOOK_SECRET` doesn't match what's in Stripe Dashboard for that endpoint. Re-copy and `config:cache` |
| Subscriptions create but invoices never appear | Queue worker isn't running. `sudo supervisorctl restart all` or check the daemon in Forge |
| `419 Page Expired` on POST | Frontend is sending CSRF token to a stateless API. The `/api` routes don't need CSRF — make sure the client uses `Accept: application/json` and (optionally) `Authorization: Bearer …` instead of cookies |
| `/docs` is exposed publicly | Set `SCRIBE_AUTH_KEY` in `.env`, recache config |
| `php artisan migrate` fails on prod | DB user may lack `CREATE` permission. Grant `ALL PRIVILEGES ON courseforge_prod.* TO 'courseforge'@'localhost';` then `FLUSH PRIVILEGES;` |
