<?php

namespace App\Http\Middleware;

use App\Enums\UsageMetric;
use App\Models\UsageRecord;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforcePlanLimit
{
    public function handle(Request $request, Closure $next, string $metric = 'api_call'): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $plan = $user->activePlan();
        if (! $plan) {
            return response()->json([
                'message' => 'No active plan. Subscribe to use this endpoint.',
            ], 402);
        }

        $usageMetric = UsageMetric::from($metric);
        $limit = $usageMetric === UsageMetric::ApiCall ? $plan->api_call_limit : $plan->ai_token_limit;

        if ($limit === 0) {
            return $next($request); // 0 = unlimited
        }

        [$periodStart, $periodEnd] = $this->currentPeriod($user);

        $used = UsageRecord::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->forMetric($usageMetric)
            ->between($periodStart, $periodEnd)
            ->sum('quantity');

        if ($used >= $limit) {
            return response()->json([
                'message' => "Plan limit reached for {$usageMetric->label()} this period.",
                'limit' => $limit,
                'used' => $used,
                'reset_at' => $periodEnd->toIso8601String(),
            ], 429)->header('Retry-After', $periodEnd->diffInSeconds(now()));
        }

        return $next($request);
    }

    protected function currentPeriod($user): array
    {
        // Bucket by calendar month — keeps the limit check fast and DB-only.
        // For Stripe-aligned periods we'd cache subscription.current_period_* on the subscriptions
        // table during webhook updates and read from there instead.
        return [now()->startOfMonth(), now()->endOfMonth()];
    }
}
