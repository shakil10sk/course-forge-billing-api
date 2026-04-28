<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_only_sees_their_own_invoices(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        Invoice::withoutGlobalScopes()->create([
            'user_id' => $alice->id,
            'stripe_invoice_id' => 'in_alice',
            'status' => InvoiceStatus::Paid,
            'amount_cents' => 4900,
            'currency' => 'usd',
            'issued_at' => now(),
        ]);

        Invoice::withoutGlobalScopes()->create([
            'user_id' => $bob->id,
            'stripe_invoice_id' => 'in_bob',
            'status' => InvoiceStatus::Paid,
            'amount_cents' => 1900,
            'currency' => 'usd',
            'issued_at' => now(),
        ]);

        $this->actingAs($alice, 'sanctum')->getJson('/api/invoices')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.amount_cents', 4900);
    }

    public function test_invoice_download_falls_back_to_local_pdf_when_no_stripe_url(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::withoutGlobalScopes()->create([
            'user_id' => $user->id,
            'stripe_invoice_id' => 'in_local',
            'number' => 'INV-001',
            'status' => InvoiceStatus::Paid,
            'amount_cents' => 4900,
            'currency' => 'usd',
            'issued_at' => now(),
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')->get("/api/invoices/{$invoice->id}/download");

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
    }
}
