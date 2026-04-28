<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\SubscribeRequest;
use App\Http\Requests\Subscription\SwapPlanRequest;
use App\Mail\PlanChangedMail;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Laravel\Cashier\Exceptions\IncompletePayment;
use Stripe\Exception\CardException;

class SubscriptionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $sub = $user->subscription();

        if (! $sub) {
            return response()->json(['data' => null]);
        }

        return response()->json(['data' => $this->present($user, $sub)]);
    }

    public function store(SubscribeRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->subscribed()) {
            return response()->json(['message' => 'You already have an active subscription. Use PATCH /api/subscription to swap plans.'], 422);
        }

        $plan = Plan::where('slug', $request->input('plan_slug'))->firstOrFail();
        abort_if(! $plan->stripe_price_id, 422, 'This plan is not yet linked to a Stripe price ID.');

        $builder = $user->newSubscription('default', $plan->stripe_price_id);

        if ($plan->trial_days > 0) {
            $builder->trialDays($plan->trial_days);
        }

        if ($code = $request->input('coupon')) {
            $builder->withPromotionCode($code);
        }

        try {
            $subscription = $builder->create($request->input('payment_method_id'));
        } catch (IncompletePayment $e) {
            return response()->json([
                'message' => 'Payment requires additional confirmation.',
                'payment_url' => route('cashier.payment', ['id' => $e->payment->id]),
            ], 402);
        } catch (CardException $e) {
            return response()->json(['message' => $e->getMessage()], 402);
        }

        return response()->json(['data' => $this->present($user->refresh(), $subscription)], 201);
    }

    public function update(SwapPlanRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->subscribed(), 422, 'No active subscription to swap.');

        $newPlan = Plan::where('slug', $request->input('plan_slug'))->firstOrFail();
        abort_if(! $newPlan->stripe_price_id, 422, 'Target plan is not yet linked to a Stripe price.');

        $sub = $user->subscription();
        $current = $sub->stripe_price;

        if ($current === $newPlan->stripe_price_id) {
            return response()->json(['message' => 'Already on this plan.'], 422);
        }

        $previousPlan = Plan::where('stripe_price_id', $current)->first();
        $isUpgrade = $this->isUpgrade($current, $newPlan->stripe_price_id);

        try {
            // Upgrades invoice immediately so the user gets prorated charges; downgrades just swap.
            $isUpgrade ? $sub->swapAndInvoice($newPlan->stripe_price_id)
                       : $sub->swap($newPlan->stripe_price_id);
        } catch (IncompletePayment $e) {
            return response()->json([
                'message' => 'Payment requires additional confirmation.',
                'payment_url' => route('cashier.payment', ['id' => $e->payment->id]),
            ], 402);
        }

        if ($previousPlan) {
            Mail::to($user->email)->queue(new PlanChangedMail($user, $previousPlan, $newPlan, $isUpgrade));
        }

        return response()->json(['data' => $this->present($user->refresh(), $sub->refresh())]);
    }

    public function cancel(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->subscribed(), 422, 'No active subscription to cancel.');

        $sub = $user->subscription();
        $immediately = $request->boolean('immediately');

        $immediately ? $sub->cancelNow() : $sub->cancel();

        return response()->json(['data' => $this->present($user->refresh(), $sub->refresh())]);
    }

    public function resume(Request $request): JsonResponse
    {
        $user = $request->user();
        $sub = $user->subscription();

        abort_unless($sub && $sub->onGracePeriod(), 422, 'Subscription is not within the grace period and cannot be resumed.');

        $sub->resume();

        return response()->json(['data' => $this->present($user->refresh(), $sub->refresh())]);
    }

    protected function present($user, $sub): array
    {
        $plan = Plan::where('stripe_price_id', $sub->stripe_price)->first();

        return [
            'status' => $sub->stripe_status,
            'plan_slug' => optional($plan)->slug,
            'plan_name' => optional($plan)->name,
            'on_trial' => $sub->onTrial(),
            'trial_ends_at' => $user->trial_ends_at,
            'on_grace_period' => $sub->onGracePeriod(),
            'ends_at' => $sub->ends_at,
            'will_cancel' => $sub->canceled() && $sub->onGracePeriod(),
            'created_at' => $sub->created_at,
        ];
    }

    protected function isUpgrade(?string $currentPriceId, string $newPriceId): bool
    {
        if (! $currentPriceId) {
            return true;
        }
        $current = Plan::where('stripe_price_id', $currentPriceId)->first();
        $new = Plan::where('stripe_price_id', $newPriceId)->first();
        if (! $current || ! $new) {
            return true;
        }
        return $new->price_cents > $current->price_cents;
    }
}
