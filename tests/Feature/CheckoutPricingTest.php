<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SubscriptionApiService;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CheckoutPricingTest extends TestCase
{
    public function test_checkout_uses_the_catalog_variant_for_the_selected_period(): void
    {
        $monthly = ['id' => 3, 'plan_key' => 'essentials', 'billing_period' => 'monthly', 'price' => '89.00', 'currency' => 'USD'];
        $yearly = ['id' => 4, 'plan_key' => 'essentials', 'billing_period' => 'yearly', 'price' => '897.12', 'currency' => 'USD'];
        $this->mock(SubscriptionApiService::class)->shouldReceive('getPlans')->twice()
            ->andReturn(['success' => true, 'data' => ['data' => [$monthly, $yearly]]]);

        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'client']));

        foreach ([['plan' => 4], ['plan' => 3, 'period' => 'yearly']] as $parameters) {
            $this->get(route('checkout', $parameters))->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Checkout/Index')
                ->where('billingPeriod', 'yearly')
                ->where('plan.id', 4)
                ->where('plan.price', '897.12'));
        }
    }
}
