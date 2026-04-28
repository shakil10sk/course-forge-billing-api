<?php

namespace App\Http\Controllers\Api;

use App\Enums\UsageMetric;
use App\Http\Controllers\Controller;
use App\Models\UsageRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $plan = $user->activePlan();

        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        $records = UsageRecord::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->between($start, $end)
            ->selectRaw('metric, SUM(quantity) as total')
            ->groupBy('metric')
            ->pluck('total', 'metric');

        $apiCalls = (int) ($records[UsageMetric::ApiCall->value] ?? 0);
        $aiTokens = (int) ($records[UsageMetric::AiTokens->value] ?? 0);

        $apiLimit = $plan?->api_call_limit ?? 0;
        $tokenLimit = $plan?->ai_token_limit ?? 0;

        return response()->json([
            'period_start' => $start->toIso8601String(),
            'period_end' => $end->toIso8601String(),
            'plan_slug' => optional($plan)->slug,
            'metrics' => [
                'api_calls' => [
                    'used' => $apiCalls,
                    'limit' => $apiLimit,
                    'remaining' => $apiLimit === 0 ? null : max($apiLimit - $apiCalls, 0),
                ],
                'ai_tokens' => [
                    'used' => $aiTokens,
                    'limit' => $tokenLimit,
                    'remaining' => $tokenLimit === 0 ? null : max($tokenLimit - $aiTokens, 0),
                ],
            ],
            'by_endpoint' => UsageRecord::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->between($start, $end)
                ->selectRaw('endpoint, COUNT(*) as calls')
                ->groupBy('endpoint')
                ->orderByDesc('calls')
                ->limit(10)
                ->get(),
        ]);
    }
}
