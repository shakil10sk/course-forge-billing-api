<x-mail::message>
# Your trial has ended

Hi {{ $user->name }},

@if ($converted)
Your 14-day trial just wrapped up and your paid plan is now active. Your card has been charged for the first billing period — you'll find the receipt in your invoices.

Nothing changes for you — keep building.
@else
Your trial has ended and your subscription wasn't renewed. Your account is still here, but the metered API surface is now limited.

If you'd like to come back, you can subscribe to any plan from your dashboard.
@endif

<x-mail::button :url="config('app.url')">
Manage my subscription
</x-mail::button>

— {{ config('app.name') }}
</x-mail::message>
