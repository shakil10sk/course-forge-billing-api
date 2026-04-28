# Architecture Notes

A few decisions worth calling out — not a tutorial, just the thinking behind the parts that aren't obvious.

## Multi-tenancy

Every per-user resource (`invoices`, `usage_records`, etc.) uses the `BelongsToUser` trait + `BelongsToUserScope` global scope. Reads are auto-filtered to `auth()->id()`, and writes auto-fill `user_id` on `creating`. Webhook handlers and admin queries explicitly bypass with `withoutGlobalScopes()` since they need to operate across all users.

This is the same approach the CRM uses. It's lightweight, you can't accidentally leak across tenants without typing the bypass call, and it's very obvious what's going on when reading the model.

## Idempotent webhooks

Stripe will resend a webhook if it doesn't get a 2xx within 30 seconds, and you're guaranteed to receive duplicates eventually. Every event hitting `/api/stripe/webhook` is recorded in `webhook_events` keyed on `stripe_event_id`. A duplicate event is a no-op — we 200 immediately and never run the handler again.

The handler runs *inside* the row's lifecycle: `firstOrCreate` → handler → `markProcessed`. If a handler throws, the row is left without `processed_at`, the error is logged on the row, and Stripe retries. Once it succeeds, the duplicate guard takes over.

## Usage metering

Two metrics: `api_call` (incremented per request via the `TrackApiUsage` middleware) and `ai_tokens` (recorded explicitly inside controllers that consume LLM tokens). Both go to the same `usage_records` table with a `metric` enum.

Period bucketing is **calendar month** for now — fast SQL, no extra Stripe API calls in the request path. The trade-off is that the user's "month" doesn't perfectly align with their Stripe billing cycle. To fix that properly, we'd cache `current_period_start` / `current_period_end` on the local `subscriptions` row during the `customer.subscription.updated` webhook and read from there.

## Rate limiting

Per-plan rate limits are applied via `ApplyPlanRateLimit` middleware which looks up the user's active plan and picks a `Limit::perMinute()` budget. Free 60 rpm, Starter 120, Pro 600, Team 1800. Standard `X-RateLimit-*` headers are exposed on every metered response so clients can self-throttle.

## Auth model

Sanctum personal access tokens, not session cookies. One token per device (named via `device_name` on register/login). Logout deletes the current token only — other devices stay signed in. `refresh` revokes + reissues, useful for clients that want short-lived tokens.

Email verification + password reset use Laravel's standard flows. The verification URL is signed and expires; the reset is token-based with database storage.

## Why no Services / Repositories

Same call as the CRM. For an API of this size, the indirection costs more than it buys. Logic lives in controllers and model methods. If a controller method gets long enough to feel uncomfortable, it gets pulled out — usually onto the model, sometimes into a Job.

## Deployment

Single Linux box (DigitalOcean $6 droplet is enough). nginx → php-fpm. Queue worker runs as a systemd unit so jobs (emails, usage reporting) drain in the background. Stripe webhook URL is pointed at `/api/stripe/webhook`. Mailer swaps from Mailtrap to Postmark/Resend in prod.

Backups: daily SQLite/MySQL dump to S3-compatible storage. That's it.
