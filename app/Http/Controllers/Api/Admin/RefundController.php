<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Refund;
use Stripe\Stripe;

class RefundController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'amount_cents' => ['nullable', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'in:requested_by_customer,duplicate,fraudulent'],
        ]);

        $invoice = Invoice::withoutGlobalScopes()->findOrFail($data['invoice_id']);
        abort_unless($invoice->isPaid(), 422, 'Only paid invoices can be refunded.');

        $amount = $data['amount_cents'] ?? $invoice->amount_paid_cents;
        abort_if($amount > $invoice->amount_paid_cents, 422, 'Refund amount exceeds the paid amount.');

        Stripe::setApiKey(config('cashier.secret'));

        $stripeInvoice = \Stripe\Invoice::retrieve($invoice->stripe_invoice_id);
        $chargeId = $stripeInvoice->charge ?? null;
        abort_if(! $chargeId, 422, 'Invoice has no associated charge to refund.');

        $refund = DB::transaction(function () use ($chargeId, $amount, $data, $invoice, $request) {
            $refund = Refund::create([
                'charge' => $chargeId,
                'amount' => $amount,
                'reason' => $data['reason'] ?? 'requested_by_customer',
            ]);

            // Mirror the refund on the local invoice and snapshot who did it for auditing.
            $isFullRefund = $amount >= $invoice->amount_paid_cents;
            $invoice->update([
                'status' => $isFullRefund ? InvoiceStatus::Void : $invoice->status,
                'amount_paid_cents' => max($invoice->amount_paid_cents - $amount, 0),
            ]);

            Log::info('Admin refund issued', [
                'admin_id' => $request->user()->id,
                'admin_email' => $request->user()->email,
                'invoice_id' => $invoice->id,
                'stripe_refund_id' => $refund->id,
                'amount_cents' => $amount,
                'reason' => $data['reason'] ?? 'requested_by_customer',
            ]);

            return $refund;
        });

        return response()->json([
            'data' => [
                'refund_id' => $refund->id,
                'amount_cents' => $refund->amount,
                'status' => $refund->status,
                'invoice_id' => $invoice->id,
                'invoice_status' => $invoice->fresh()->status->value,
            ],
        ], 201);
    }
}
