<?php

namespace Tests\Feature\Webhooks;

use App\Enums\InvoiceStatus;
use App\Jobs\SendInvoiceReceipt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class InvoicePaidTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_paid_creates_local_invoice_and_dispatches_receipt(): void
    {
        config(['cashier.webhook.secret' => null]);
        Bus::fake();

        $user = User::factory()->create(['stripe_id' => 'cus_test_42']);

        $this->postJson('/api/stripe/webhook', [
            'id' => 'evt_paid_001',
            'type' => 'invoice.paid',
            'data' => ['object' => [
                'id' => 'in_test_001',
                'customer' => 'cus_test_42',
                'number' => 'COURSE-2026-001',
                'amount_due' => 4900,
                'amount_paid' => 4900,
                'currency' => 'usd',
                'hosted_invoice_url' => 'https://stripe.test/i/in_test_001',
                'invoice_pdf' => 'https://stripe.test/i/in_test_001.pdf',
                'created' => now()->timestamp,
                'status_transitions' => ['paid_at' => now()->timestamp],
            ]],
        ])->assertOk();

        $this->assertDatabaseHas('invoices', [
            'stripe_invoice_id' => 'in_test_001',
            'user_id' => $user->id,
            'status' => InvoiceStatus::Paid->value,
            'amount_cents' => 4900,
        ]);

        $this->assertDatabaseHas('webhook_events', ['stripe_event_id' => 'evt_paid_001']);
        Bus::assertDispatched(SendInvoiceReceipt::class);
    }

    public function test_invoice_paid_for_unknown_customer_is_silently_ignored(): void
    {
        config(['cashier.webhook.secret' => null]);

        $this->postJson('/api/stripe/webhook', [
            'id' => 'evt_paid_002',
            'type' => 'invoice.paid',
            'data' => ['object' => [
                'id' => 'in_test_002',
                'customer' => 'cus_does_not_exist',
                'amount_due' => 100,
                'amount_paid' => 100,
                'currency' => 'usd',
            ]],
        ])->assertOk();

        $this->assertDatabaseCount('invoices', 0);
    }
}
