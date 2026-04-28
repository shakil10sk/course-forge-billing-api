<?php

namespace App\Http\Middleware;

use App\Enums\PlanSlug;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyPlanRateLimit
{
    public function __construct(protected RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $key = 'plan-rate:'.($user?->id ?? $request->ip());

        $perMinute = $this->limitFor($user);

        if ($this->limiter->tooManyAttempts($key, $perMinute)) {
            $retry = $this->limiter->availableIn($key);
            return response()->json([
                'message' => 'Too many requests.',
                'retry_after' => $retry,
            ], 429)
                ->header('Retry-After', $retry)
                ->header('X-RateLimit-Limit', $perMinute)
                ->header('X-RateLimit-Remaining', 0);
        }

        $this->limiter->hit($key, 60);
        $remaining = max($perMinute - $this->limiter->attempts($key), 0);

        $response = $next($request);

        return $response
            ->header('X-RateLimit-Limit', $perMinute)
            ->header('X-RateLimit-Remaining', $remaining);
    }

    protected function limitFor($user): int
    {
        if (! $user) {
            return 30;
        }
        $plan = $user->activePlan();
        return match (optional($plan)->slug) {
            PlanSlug::Team->value => 1800,
            PlanSlug::Pro->value => 600,
            PlanSlug::Starter->value => 120,
            default => 60,
        };
    }
}
