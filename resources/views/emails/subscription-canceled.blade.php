<x-mail::message>
# Subscription canceled

Hi {{ $user->name }},

Your CourseForge subscription has been canceled. You'll keep access until the end of your current billing period.

If this was a mistake, you can re-subscribe any time — your account, settings and history are still here waiting.

<x-mail::button :url="config('app.url')">
Reactivate my subscription
</x-mail::button>

Thanks for trying CourseForge. If you have a minute, we'd love to know what didn't work for you — just reply to this email.

— {{ config('app.name') }}
</x-mail::message>
