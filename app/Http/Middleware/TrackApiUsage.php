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

        if ($request->user() && $response->getStatusCode() < 500) {
            // Defer the insert so we don't block the response.
            UsageRecord::withoutGlobalScopes()->create([
                'user_id' => $request->user()->id,
                'metric' => UsageMetric::ApiCall,
                'quantity' => 1,
                'endpoint' => $request->path(),
                'method' => $request->method(),
                'status_code' => $response->getStatusCode(),
                'metered_at' => now(),
            ]);
        }

        return $response;
    }
}
