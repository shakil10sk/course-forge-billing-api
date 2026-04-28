<x-mail::message>
# Receipt — {{ $invoice->number ?? 'Invoice #'.$invoice->id }}

Thanks for your payment. Your invoice is attached below for your records.

| | |
| --- | --- |
| **Amount** | {{ $invoice->amountFormatted() }} |
| **Status** | {{ $invoice->status->label() }} |
| **Paid on** | {{ optional($invoice->paid_at)->toFormattedDateString() }} |

@if ($invoice->hosted_invoice_url)
<x-mail::button :url="$invoice->hosted_invoice_url">
View on Stripe
</x-mail::button>
@endif

If anything looks off, just reply to this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
