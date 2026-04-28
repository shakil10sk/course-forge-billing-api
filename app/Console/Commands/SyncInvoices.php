<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Stripe\Stripe;
use Stripe\Invoice as StripeInvoice;

class SyncInvoices extends Command
{
    protected $signature = 'invoices:sync {--user-id= : Sync only one user}';
    protected $description = 'Backfill the local invoices mirror from Stripe.';

    public function handle(): int
    {
        Stripe::setApiKey(config('cashier.secret'));

        $users = User::query()
            ->whereNotNull('stripe_id')
            ->when($this->option('user-id'), fn ($q, $id) => $q->where('id', $id))
            ->cursor();

        $count = 0;
        foreach ($users as $user) {
            $stripeInvoices = StripeInvoice::all(['customer' => $user->stripe_id, 'limit' => 100]);
            foreach ($stripeInvoices->data as $stripe) {
                Invoice::withoutGlobalScopes()->updateOrCreate(
                    ['stripe_invoice_id' => $stripe->id],
                    [
                        'user_id' => $user->id,
                        'number' => $stripe->number,
                        'status' => $this->mapStatus($stripe->status),
                        'amount_cents' => $stripe->amount_due,
                        'amount_paid_cents' => $stripe->amount_paid,
                        'currency' => $stripe->currency,
                        'hosted_invoice_url' => $stripe->hosted_invoice_url,
                        'pdf_url' => $stripe->invoice_pdf,
                        'issued_at' => $stripe->created ? Carbon::createFromTimestamp($stripe->created) : null,
                        'paid_at' => $stripe->status_transitions->paid_at ?? null
                            ? Carbon::createFromTimestamp($stripe->status_transitions->paid_at)
                            : null,
                    ]
                );
                $count++;
            }
        }

        $this->info("Synced {$count} invoices.");
        return self::SUCCESS;
    }

    protected function mapStatus(?string $stripeStatus): InvoiceStatus
    {
        return match ($stripeStatus) {
            'paid' => InvoiceStatus::Paid,
            'open' => InvoiceStatus::Open,
            'void' => InvoiceStatus::Void,
            'uncollectible' => InvoiceStatus::Uncollectible,
            default => InvoiceStatus::Draft,
        };
    }
}
