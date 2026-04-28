<?php

namespace Tests\Feature;

use App\Enums\UsageMetric;
use App\Models\Plan;
use App\Models\UsageRecord;
use App\Models\User;
use Database\Seeders\PlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlansSeeder::class);
    }

    public function test_a_metered_request_increments_the_usage_counter(): void
    {
        $user = $this->userOnPlan('starter');

        $this->actingAs($user, 'sanctum')->getJson('/api/courses')->assertOk();

        $this->assertDatabaseHas('usage_records', [
            'user_id' => $user->id,
            'metric' => UsageMetric::ApiCall->value,
            'method' => 'GET',
            'status_code' => 200,
        ]);
    }

    public function test_usage_summary_returns_current_period_breakdown(): void
    {
        $user = $this->userOnPlan('pro');
        UsageRecord::withoutGlobalScopes()->create([
            'user_id' => $user->id,
            'metric' => UsageMetric::ApiCall,
            'quantity' => 5,
            'metered_at' => now(),
        ]);

        $this->actingAs($user, 'sanctum')->getJson('/api/usage')
            ->assertOk()
            ->assertJsonPath('plan_slug', 'pro')
            ->assertJsonPath('metrics.api_calls.used', 5);
    }

    protected function userOnPlan(string $slug): User
    {
        $plan = Plan::where('slug', $slug)->firstOrFail();
        $user = User::factory()->create();

        // Stub a Cashier subscription row so activePlan() resolves.
        $user->subscriptions()->create([
            'type' => 'default',
            'stripe_id' => 'sub_test_'.$user->id,
            'stripe_status' => 'active',
            'stripe_price' => $plan->stripe_price_id ?: 'price_'.$slug,
            'quantity' => 1,
        ]);

        // Make sure activePlan() can find the plan when stripe_price_id is null in seeded data.
        if (! $plan->stripe_price_id) {
            $plan->update(['stripe_price_id' => 'price_'.$slug]);
        }

        return $user->fresh();
    }
}
