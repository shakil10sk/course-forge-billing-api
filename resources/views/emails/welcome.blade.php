<x-mail::message>
# Welcome aboard, {{ $user->name }}!

Thanks for signing up for CourseForge. Your account is ready, and you can start exploring the API right away.

Quick links to get going:

- API root: `{{ url('/') }}`
- Docs: `{{ url('/docs') }}`
- Plans: `{{ url('/api/plans') }}`

If you signed up to use a free trial, you've got 14 days of full access. After that we'll roll you into the plan you picked — or you can upgrade / downgrade any time.

Have a question? Just reply to this email.

— The {{ config('app.name') }} team
</x-mail::message>
