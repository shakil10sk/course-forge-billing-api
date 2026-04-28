<?php

namespace App\Jobs;

use App\Mail\PaymentFailedMail;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendPaymentFailedNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $userId, public int $invoiceId) {}

    public function handle(): void
    {
        $user = User::find($this->userId);
        $invoice = Invoice::withoutGlobalScopes()->find($this->invoiceId);
        if (! $user || ! $invoice) {
            return;
        }

        Mail::to($user->email)->send(new PaymentFailedMail($invoice));
    }
}
