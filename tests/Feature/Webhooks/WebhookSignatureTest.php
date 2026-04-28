<?php

namespace Tests\Feature\Webhooks;

use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookSignatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unsigned_payload_is_rejected_when_secret_is_set(): void
    {
        config(['cashier.webhook.secret' => 'whsec_test_xxx']);

        $this->postJson('/api/stripe/webhook', ['id' => 'evt_test', 'type' => 'invoice.paid'])
            ->assertStatus(403);

        $this->assertDatabaseCount('webhook_events', 0);
    }

    public function test_bad_payload_returns_400_without_creating_an_event_row(): void
    {
        config(['cashier.webhook.secret' => null]);

        $this->postJson('/api/stripe/webhook', [])
            ->assertStatus(400);

        $this->assertDatabaseCount('webhook_events', 0);
    }

    public function test_duplicate_event_id_is_a_no_op(): void
    {
        config(['cashier.webhook.secret' => null]);

        WebhookEvent::create([
            'stripe_event_id' => 'evt_seen_before',
            'type' => 'invoice.paid',
            'payload' => ['id' => 'evt_seen_before', 'type' => 'invoice.paid'],
            'processed_at' => now(),
        ]);

        $this->postJson('/api/stripe/webhook', [
            'id' => 'evt_seen_before',
            'type' => 'invoice.paid',
            'data' => ['object' => ['id' => 'in_anything', 'customer' => 'cus_anything']],
        ])->assertOk();

        // Still just the original row.
        $this->assertDatabaseCount('webhook_events', 1);
    }
}
