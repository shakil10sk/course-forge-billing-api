<?php

namespace App\Http\Middleware;

use App\Enums\UsageMetric;
use App\Models\UsageRecord;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackApiUsage
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $status = $response->getStatusCode();

        // Don't count rate-limited or server-errored responses against the user's quota.
        if ($request->user() && $status < 500 && $status !== 429) {
            UsageRecord::withoutGlobalScopes()->create([
                'user_id' => $request->user()->id,
                'metric' => UsageMetric::ApiCall,
                'quantity' => 1,
                'endpoint' => $request->path(),
                'method' => $request->method(),
                'status_code' => $status,
                'metered_at' => now(),
            ]);
        }

        return $response;
    }
}
