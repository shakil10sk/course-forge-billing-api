<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\ApplyCouponRequest;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;

class CouponController extends Controller
{
    public function apply(ApplyCouponRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->subscribed(), 422, 'No active subscription to apply a coupon to.');

        $coupon = Coupon::active()->where('code', $request->string('code'))->first();
        abort_if(! $coupon, 404, 'Coupon not found or no longer active.');
        abort_if(! $coupon->stripe_promotion_code_id, 422, 'Coupon is not linked to a Stripe promotion code.');

        $sub = $user->subscription();
        $sub->updateStripeSubscription([
            'promotion_code' => $coupon->stripe_promotion_code_id,
        ]);

        return response()->json([
            'message' => 'Coupon applied: '.$coupon->describe(),
        ]);
    }
}
