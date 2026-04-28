<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;

class PlanController extends Controller
{
    public function index(): JsonResponse
    {
        $plans = Plan::active()->ordered()->get()->map(fn (Plan $plan) => $this->present($plan));

        return response()->json(['data' => $plans]);
    }

    public function show(Plan $plan): JsonResponse
    {
        abort_unless($plan->is_active, 404);

        return response()->json(['data' => $this->present($plan)]);
    }

    protected function present(Plan $plan): array
    {
        return [
            'slug' => $plan->slug,
            'name' => $plan->name,
            'price_cents' => $plan->price_cents,
            'price' => $plan->priceFormatted(),
            'currency' => $plan->currency,
            'interval' => $plan->interval->value,
            'trial_days' => $plan->trial_days,
            'limits' => [
                'api_calls' => $plan->api_call_limit,
                'ai_tokens' => $plan->ai_token_limit,
                'seats' => $plan->seat_limit,
            ],
            'features' => $plan->features ?? [],
            'stripe_price_id' => $plan->stripe_price_id,
        ];
    }
}
