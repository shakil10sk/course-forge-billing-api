<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));

        $query = User::query()
            ->with(['subscriptions' => fn ($q) => $q->whereIn('stripe_status', ['active', 'trialing', 'past_due'])]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(25);

        $users->getCollection()->transform(function (User $user) {
            $sub = $user->subscriptions->first();
            $plan = $sub ? Plan::where('stripe_price_id', $sub->stripe_price)->first() : null;

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'created_at' => $user->created_at,
                'subscription' => $sub ? [
                    'status' => $sub->stripe_status,
                    'plan_slug' => optional($plan)->slug,
                    'plan_name' => optional($plan)->name,
                    'ends_at' => $sub->ends_at,
                ] : null,
            ];
        });

        return response()->json($users);
    }

    public function show(User $user): JsonResponse
    {
        $sub = $user->subscriptions()->latest()->first();
        $plan = $sub ? Plan::where('stripe_price_id', $sub->stripe_price)->first() : null;

        $invoices = Invoice::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->latest('issued_at')
            ->limit(10)
            ->get(['id', 'number', 'status', 'amount_cents', 'currency', 'paid_at']);

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'role', 'created_at']),
            'subscription' => $sub ? [
                'status' => $sub->stripe_status,
                'plan_slug' => optional($plan)->slug,
                'trial_ends_at' => $user->trial_ends_at,
                'ends_at' => $sub->ends_at,
            ] : null,
            'recent_invoices' => $invoices,
        ]);
    }
}
