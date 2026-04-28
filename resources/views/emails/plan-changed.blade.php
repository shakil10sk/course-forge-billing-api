<x-mail::message>
# {{ $isUpgrade ? 'You upgraded to '.$current->name : 'Plan switched to '.$current->name }}

Hi {{ $user->name }},

Your plan was changed from **{{ $previous->name }}** to **{{ $current->name }}**.

@if ($isUpgrade)
We've already invoiced the prorated difference for the rest of this billing period — you'll see the receipt land in your inbox separately. New limits are active right away.
@else
Your downgrade takes effect at the end of your current billing period. Until then you keep the higher limits you've been paying for.
@endif

| | |
| --- | --- |
| **New plan** | {{ $current->name }} |
| **Price** | {{ $current->priceFormatted() }} / {{ $current->interval->value }} |
| **API calls** | {{ $current->api_call_limit > 0 ? number_format($current->api_call_limit) : 'Unlimited' }} |
| **AI tokens** | {{ $current->ai_token_limit > 0 ? number_format($current->ai_token_limit) : 'Unlimited' }} |

<x-mail::button :url="config('app.url')">
View subscription
</x-mail::button>

— {{ config('app.name') }}
</x-mail::message>
