<?php

namespace App\Http\Controllers\Api;

use App\Enums\UsageMetric;
use App\Http\Controllers\Controller;
use App\Models\UsageRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Toy resource used to demonstrate usage metering + per-plan rate limits.
 * Each call increments the API-call counter; the AI-summarize action also
 * records AI token consumption.
 */
class CourseController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [
                ['id' => 1, 'title' => 'Intro to Laravel', 'lessons' => 12],
                ['id' => 2, 'title' => 'Stripe Cashier in Practice', 'lessons' => 8],
                ['id' => 3, 'title' => 'API Rate Limiting Patterns', 'lessons' => 6],
            ],
        ]);
    }

    public function summarize(Request $request, int $id): JsonResponse
    {
        // Pretend we asked an LLM for a summary — record token usage.
        $tokens = random_int(800, 1500);

        UsageRecord::withoutGlobalScopes()->create([
            'user_id' => $request->user()->id,
            'metric' => UsageMetric::AiTokens,
            'quantity' => $tokens,
            'endpoint' => "courses/{$id}/summarize",
            'method' => 'POST',
            'status_code' => 200,
            'meta' => ['model' => 'gpt-4o-mini'],
            'metered_at' => now(),
        ]);

        return response()->json([
            'course_id' => $id,
            'summary' => "AI-generated summary for course {$id}.",
            'tokens_used' => $tokens,
        ]);
    }
}
