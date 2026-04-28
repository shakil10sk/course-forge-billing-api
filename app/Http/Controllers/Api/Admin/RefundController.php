<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Refund;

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

        Stripe::setApiKey(config('cashier.secret'));

        // Pull the original charge ID from Stripe via the invoice's payment intent.
        $stripeInvoice = \Stripe\Invoice::retrieve($invoice->stripe_invoice_id);
        $chargeId = $stripeInvoice->charge ?? null;
        abort_if(! $chargeId, 422, 'Invoice has no associated charge to refund.');

        $refund = Refund::create([
            'charge' => $chargeId,
            'amount' => $data['amount_cents'] ?? null,
            'reason' => $data['reason'] ?? 'requested_by_customer',
        ]);

        return response()->json([
            'data' => [
                'refund_id' => $refund->id,
                'amount_cents' => $refund->amount,
                'status' => $refund->status,
                'invoice_id' => $invoice->id,
            ],
        ], 201);
    }
}
