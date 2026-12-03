<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TenantAppApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientSubscriptionUpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_higher_tier_plans_are_available_as_upgrades(): void
    {
        $currentPlan = [
            'id' => 4,
            'name' => 'Essentials (Annual)',
            'plan_key' => 'essentials',
            'price' => 897.12,
            'currency' => 'USD',
            'billing_period' => 'yearly',
            'sort_order' => 4,
            'metadata' => [],
        ];

        $apiService = $this->mock(TenantAppApiService::class);
        $apiService->shouldReceive('getTenants')
            ->once()
            ->andReturn([
                'success' => true,
                'data' => ['data' => [['id' => 51]]],
            ]);
        $apiService->shouldReceive('getSubscriptions')
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'data' => [[
                        'id' => 100,
                        'status' => 'active',
                        'ends_at' => now()->addMonths(3)->toIso8601String(),
                        'plan' => $currentPlan,
                        'payment_transactions' => [
                            [
                                'created_at' => '2026-11-01T00:00:00Z',
                                'status' => 'paid',
                                'amount' => 74.76,
                                'currency' => 'USD',
                                'billing_period' => 'yearly',
                            ],
                        ],
                    ]],
                ],
            ]);
        $apiService->shouldReceive('getPlans')
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'data' => [
                        [
                            'id' => 1,
                            'name' => 'EasyStart',
                            'plan_key' => 'easystart',
                            'price' => 49,
                            'sort_order' => 1,
                        ],
                        [
                            'id' => 3,
                            'name' => 'Essentials',
                            'plan_key' => 'essentials',
                            'price' => 89,
                            'sort_order' => 3,
                        ],
                        [
                            'id' => 5,
                            'name' => 'Advanced',
                            'plan_key' => 'advanced',
                            'price' => 119,
                            'billing_period' => 'monthly',
                            'sort_order' => 5,
                        ],
                    ],
                ],
            ]);

        $user = User::factory()->create([
            'role' => 'client',
            'email' => 'client@example.test',
        ]);

        $response = $this->actingAs($user)->get(route('client.subscription'));

        $response->assertOk()
            ->assertDontSee(route('checkout', 1), false)
            ->assertDontSee(route('checkout', 3), false)
            ->assertSee(route('checkout', ['plan' => 5, 'schedule' => 1]), false)
            ->assertSee('Zakaži prelazak')
            ->assertSee('USD 74.76')
            ->assertDontSee('USD 897.12');

        config(['services.tenant_app.url' => 'http://127.0.0.1:8001']);
        $this->get(route('checkout', ['plan' => 5, 'schedule' => 1]))
            ->assertRedirect('http://127.0.0.1:8001/plans/schedule/5');
    }
}
