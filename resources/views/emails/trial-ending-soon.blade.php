<x-mail::message>
# Your trial ends in 3 days

Hi {{ $user->name }},

Just a heads up — your free trial ends in 3 days. After that, your subscription will roll into the paid plan you signed up with, and you'll be charged automatically.

If you want to change plans or cancel before the trial ends, you can do that from your account.

<x-mail::button :url="config('app.url')">
Manage my subscription
</x-mail::button>

Thanks for trying CourseForge.

— {{ config('app.name') }}
</x-mail::message>
