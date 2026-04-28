<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class MetricsController extends Controller
{
    public function show(): JsonResponse
    {
        $monthlySubs = DB::table('subscriptions')
            ->whereIn('stripe_status', ['active', 'trialing'])
            ->select('stripe_price', DB::raw('count(*) as subs'))
            ->groupBy('stripe_price')
            ->get();

        $mrr = 0;
        $byPlan = [];

        foreach ($monthlySubs as $row) {
            $plan = Plan::where('stripe_price_id', $row->stripe_price)->first();
            if (! $plan) {
                continue;
            }
            $monthly = $plan->interval->value === 'year'
                ? intdiv($plan->price_cents, 12)
                : $plan->price_cents;

            $mrr += $monthly * $row->subs;
            $byPlan[$plan->slug] = ['subscribers' => (int) $row->subs, 'mrr_cents' => $monthly * $row->subs];
        }

        $churned30d = DB::table('subscriptions')
            ->where('stripe_status', 'canceled')
            ->where('updated_at', '>=', now()->subDays(30))
            ->count();

        $activeAtStart = DB::table('subscriptions')
            ->where('created_at', '<=', now()->subDays(30))
            ->whereIn('stripe_status', ['active', 'trialing', 'canceled'])
            ->count();

        $churnRate = $activeAtStart > 0 ? round(($churned30d / $activeAtStart) * 100, 2) : 0;

        $revenue30d = Invoice::withoutGlobalScopes()
            ->where('status', InvoiceStatus::Paid)
            ->where('paid_at', '>=', now()->subDays(30))
            ->sum('amount_paid_cents');

        $trialConversionRate = $this->trialConversionRate();

        return response()->json([
            'mrr_cents' => $mrr,
            'arr_cents' => $mrr * 12,
            'by_plan' => $byPlan,
            'churn_30d' => [
                'canceled' => $churned30d,
                'rate_percent' => $churnRate,
            ],
            'revenue_30d_cents' => (int) $revenue30d,
            'trial_conversion_rate_percent' => $trialConversionRate,
        ]);
    }

    protected function trialConversionRate(): float
    {
        $trialsEnded = DB::table('subscriptions')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', now())
            ->where('trial_ends_at', '>=', now()->subDays(60))
            ->count();

        if ($trialsEnded === 0) {
            return 0.0;
        }

        $converted = DB::table('subscriptions')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', now())
            ->where('trial_ends_at', '>=', now()->subDays(60))
            ->where('stripe_status', 'active')
            ->count();

        return round(($converted / $trialsEnded) * 100, 2);
    }
}
