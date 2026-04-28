<x-mail::message>
# Payment failed

We were unable to charge your card for invoice **{{ $invoice->number ?? '#'.$invoice->id }}** ({{ $invoice->amountFormatted() }}).

Stripe will automatically retry the payment over the next few days. To avoid an interruption, you can update your payment method now.

@if ($invoice->hosted_invoice_url)
<x-mail::button :url="$invoice->hosted_invoke_url ?? $invoice->hosted_invoice_url">
Update payment method
</x-mail::button>
@endif

If you've already updated your card, ignore this email — the next retry will sort things out.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
