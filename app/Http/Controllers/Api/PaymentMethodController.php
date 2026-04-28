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

        $pm = $user->addPaymentMethod($request->string('payment_method_id'));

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
        $pm = collect($user->paymentMethods())->firstWhere('id', $id);

        abort_if(! $pm, 404, 'Payment method not found.');

        $pm->delete();

        return response()->json(['message' => 'Payment method removed.']);
    }
}
