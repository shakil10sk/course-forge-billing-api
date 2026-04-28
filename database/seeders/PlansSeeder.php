<?php

namespace Database\Seeders;

use App\Enums\PlanInterval;
use App\Enums\PlanSlug;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlansSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => PlanSlug::FreeTrial->value,
                'name' => 'Free Trial',
                'stripe_price_id' => null,
                'price_cents' => 0,
                'interval' => PlanInterval::Monthly->value,
                'trial_days' => 14,
                'api_call_limit' => 1_000,
                'ai_token_limit' => 50_000,
                'seat_limit' => 1,
                'features' => [
                    '14-day full access',
                    '1,000 API calls',
                    '50K AI tokens',
                    'Email support',
                ],
                'sort_order' => 0,
            ],
            [
                'slug' => PlanSlug::Starter->value,
                'name' => 'Starter',
                // Replace these with the real price IDs you create in your Stripe dashboard.
                'stripe_price_id' => env('STRIPE_PRICE_STARTER'),
                'price_cents' => 1900,
                'interval' => PlanInterval::Monthly->value,
                'trial_days' => 0,
                'api_call_limit' => 10_000,
                'ai_token_limit' => 500_000,
                'seat_limit' => 3,
                'features' => [
                    '10,000 API calls / month',
                    '500K AI tokens / month',
                    '3 seats',
                    'Email support',
                ],
                'sort_order' => 1,
            ],
            [
                'slug' => PlanSlug::Pro->value,
                'name' => 'Pro',
                'stripe_price_id' => env('STRIPE_PRICE_PRO'),
                'price_cents' => 4900,
                'interval' => PlanInterval::Monthly->value,
                'trial_days' => 0,
                'api_call_limit' => 100_000,
                'ai_token_limit' => 5_000_000,
                'seat_limit' => 10,
                'features' => [
                    '100,000 API calls / month',
                    '5M AI tokens / month',
                    '10 seats',
                    'Priority support',
                    'Webhook access',
                ],
                'sort_order' => 2,
            ],
            [
                'slug' => PlanSlug::Team->value,
                'name' => 'Team',
                'stripe_price_id' => env('STRIPE_PRICE_TEAM'),
                'price_cents' => 9900,
                'interval' => PlanInterval::Monthly->value,
                'trial_days' => 0,
                'api_call_limit' => 0, // unlimited
                'ai_token_limit' => 0, // unlimited
                'seat_limit' => 50,
                'features' => [
                    'Unlimited API calls',
                    'Unlimited AI tokens',
                    '50 seats',
                    'Priority support + dedicated Slack',
                    'Custom rate limits',
                    'SSO',
                ],
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $data) {
            Plan::updateOrCreate(['slug' => $data['slug']], $data);
        }
    }
}
