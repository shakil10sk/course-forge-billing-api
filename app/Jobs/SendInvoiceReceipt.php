<?php

namespace App\Jobs;

use App\Mail\InvoiceReceiptMail;
use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendInvoiceReceipt implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $invoiceId) {}

    public function handle(): void
    {
        $invoice = Invoice::withoutGlobalScopes()->with('user')->find($this->invoiceId);
        if (! $invoice || ! $invoice->user) {
            return;
        }

        Mail::to($invoice->user->email)->send(new InvoiceReceiptMail($invoice));
    }
}
