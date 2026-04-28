<?php

namespace App\Http\Controllers\Api;

use App\Enums\InvoiceStatus;
use App\Jobs\SendInvoiceReceipt;
use App\Jobs\SendPaymentFailedNotification;
use App\Jobs\SendSubscriptionCanceledEmail;
use App\Jobs\SendTrialEndedEmail;
use App\Jobs\SendTrialEndingSoonEmail;
use App\Models\Invoice;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Cashier\Http\Controllers\WebhookController as CashierWebhookController;
use Symfony\Component\HttpFoundation\Response;

class StripeWebhookController extends CashierWebhookController
{
    public function handleWebhook(Request $request)
    {
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload) || empty($payload['id']) || empty($payload['type'])) {
            return new Response('Bad payload', 400);
        }

        // Idempotency — if we've already processed this Stripe event, ack with 200 and stop.
        if (WebhookEvent::where('stripe_event_id', $payload['id'])->whereNotNull('processed_at')->exists()) {
            return new Response('Already processed', 200);
        }

        $event = WebhookEvent::firstOrCreate(
            ['stripe_event_id' => $payload['id']],
            ['type' => $payload['type'], 'payload' => $payload]
        );

        try {
            $response = parent::handleWebhook($request);
            $event->markProcessed();

            return $response;
        } catch (\Throwable $e) {
            Log::error('Stripe webhook handler failed', [
                'event_id' => $payload['id'],
                'type' => $payload['type'],
                'error' => $e->getMessage(),
            ]);
            $event->markFailed($e->getMessage());
            throw $e;
        }
    }

    protected function handleInvoicePaid(array $payload): Response
    {
        $invoice = $this->upsertInvoice($payload['data']['object'], InvoiceStatus::Paid);

        if ($invoice) {
            SendInvoiceReceipt::dispatch($invoice->id);
        }

        return $this->successMethod();
    }

    protected function handleInvoicePaymentSucceeded(array $payload): Response
    {
        // Stripe fires both invoice.paid and invoice.payment_succeeded — same handling.
        return $this->handleInvoicePaid($payload);
    }

    protected function handleInvoicePaymentFailed(array $payload): Response
    {
        $invoice = $this->upsertInvoice($payload['data']['object'], InvoiceStatus::Open);

        $user = $invoice?->user;
        if ($user) {
            SendPaymentFailedNotification::dispatch($user->id, $invoice->id);
        }

        return $this->successMethod();
    }

    protected function handleCustomerSubscriptionUpdated(array $payload)
    {
        // Let Cashier sync first, then layer our state-tracking on top.
        $response = parent::handleCustomerSubscriptionUpdated($payload);

        $previousStatus = $payload['data']['previous_attributes']['status'] ?? null;
        $currentStatus = $payload['data']['object']['status'] ?? null;

        if ($previousStatus === 'trialing' && $currentStatus !== 'trialing') {
            $user = $this->getUserByStripeId($payload['data']['object']['customer'] ?? null);
            if ($user) {
                $converted = in_array($currentStatus, ['active', 'past_due'], true);
                SendTrialEndedEmail::dispatch($user->id, $converted);
            }
        }

        return $response;
    }

    protected function handleCustomerSubscriptionDeleted(array $payload)
    {
        $response = parent::handleCustomerSubscriptionDeleted($payload);

        $user = $this->getUserByStripeId($payload['data']['object']['customer'] ?? null);
        if ($user) {
            SendSubscriptionCanceledEmail::dispatch($user->id);
        }

        return $response;
    }

    protected function handleCustomerSubscriptionTrialWillEnd(array $payload): Response
    {
        $user = $this->getUserByStripeId($payload['data']['object']['customer'] ?? null);
        if ($user) {
            SendTrialEndingSoonEmail::dispatch($user->id);
        }

        return $this->successMethod();
    }

    protected function handleChargeRefunded(array $payload): Response
    {
        // Stripe-hosted invoice + the local mirror gets refreshed via invoice.updated separately.
        Log::info('Charge refunded', ['charge_id' => $payload['data']['object']['id'] ?? null]);

        return $this->successMethod();
    }

    protected function upsertInvoice(array $data, InvoiceStatus $status): ?Invoice
    {
        $user = $this->getUserByStripeId($data['customer'] ?? null);
        if (! $user) {
            return null;
        }

        $invoice = Invoice::withoutGlobalScopes()->updateOrCreate(
            ['stripe_invoice_id' => $data['id']],
            [
                'user_id' => $user->id,
                'number' => $data['number'] ?? null,
                'status' => $status,
                'amount_cents' => $data['amount_due'] ?? 0,
                'amount_paid_cents' => $data['amount_paid'] ?? 0,
                'currency' => strtolower($data['currency'] ?? 'usd'),
                'hosted_invoice_url' => $data['hosted_invoice_url'] ?? null,
                'pdf_url' => $data['invoice_pdf'] ?? null,
                'issued_at' => isset($data['created']) ? Carbon::createFromTimestamp($data['created']) : null,
                'paid_at' => isset($data['status_transitions']['paid_at']) && $data['status_transitions']['paid_at']
                    ? Carbon::createFromTimestamp($data['status_transitions']['paid_at'])
                    : null,
            ]
        );

        return $invoice;
    }
}
