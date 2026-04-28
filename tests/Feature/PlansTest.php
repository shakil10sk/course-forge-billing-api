<?php

namespace Tests\Feature;

use Database\Seeders\PlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlansTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlansSeeder::class);
    }

    public function test_anyone_can_list_active_plans(): void
    {
        $this->getJson('/api/plans')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'free_trial')
            ->assertJsonCount(4, 'data')
            ->assertJsonStructure(['data' => [['slug', 'name', 'price_cents', 'limits' => ['api_calls', 'ai_tokens']]]]);
    }

    public function test_a_specific_plan_can_be_fetched_by_slug(): void
    {
        $this->getJson('/api/plans/pro')
            ->assertOk()
            ->assertJsonPath('data.slug', 'pro')
            ->assertJsonPath('data.price_cents', 4900);
    }

    public function test_unknown_plan_slug_returns_404(): void
    {
        $this->getJson('/api/plans/does-not-exist')->assertNotFound();
    }
}
