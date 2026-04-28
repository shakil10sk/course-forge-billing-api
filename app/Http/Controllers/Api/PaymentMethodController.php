<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\AttachPaymentMethodRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentMethodController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasStripeId()) {
            return response()->json(['data' => [], 'default' => null]);
        }

        $methods = collect($user->paymentMethods())->map(function ($pm) {
            return [
                'id' => $pm->id,
                'brand' => $pm->card->brand ?? null,
                'last_four' => $pm->card->last4 ?? null,
                'exp_month' => $pm->card->exp_month ?? null,
                'exp_year' => $pm->card->exp_year ?? null,
            ];
        });

        return response()->json([
            'data' => $methods,
            'default' => optional($user->defaultPaymentMethod())->id,
        ]);
    }

    public function setupIntent(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->createOrGetStripeCustomer();
        $intent = $user->createSetupIntent();

        return response()->json([
            'client_secret' => $intent->client_secret,
        ]);
    }

    public function store(AttachPaymentMethodRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->createOrGetStripeCustomer();

        $pm = $user->addPaymentMethod($request->input('payment_method_id'));

        if ($request->boolean('set_default', true)) {
            $user->updateDefaultPaymentMethod($pm->id);
        }

        return response()->json([
            'data' => [
                'id' => $pm->id,
                'brand' => $pm->card->brand ?? null,
                'last_four' => $pm->card->last4 ?? null,
            ],
        ], 201);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $methods = collect($user->paymentMethods());
        $pm = $methods->firstWhere('id', $id);

        abort_if(! $pm, 404, 'Payment method not found.');

        // Don't let a user with an active subscription delete their last/only card —
        // Stripe will fail the next renewal and put them in past_due.
        if ($methods->count() === 1 && $user->subscribed()) {
            abort(422, 'You cannot remove your only payment method while you have an active subscription. Add another card first.');
        }

        $isDefault = $user->defaultPaymentMethod()?->id === $id;
        $pm->delete();

        // If we removed the default, promote one of the remaining cards.
        if ($isDefault) {
            $next = collect($user->paymentMethods())->first();
            if ($next) {
                $user->updateDefaultPaymentMethod($next->id);
            }
        }

        return response()->json(['message' => 'Payment method removed.']);
    }
}
