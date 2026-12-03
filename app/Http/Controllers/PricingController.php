<?php

namespace App\Http\Controllers;

use App\Services\TenantAppApiService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PricingController extends Controller
{
    protected TenantAppApiService $apiService;

    public function __construct(TenantAppApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    public function index(Request $request)
    {
        // Get active customer-facing plans from the Core App API.
        // This reads the real plan packages, not a hardcoded list.
        $response = $this->apiService->getPlans([
            'is_active' => true,
            'is_visible_to_customers' => true,
        ]);
        
        $plans = $response['success'] ? $response['data'] : [];

        // Handle paginated response
        if (is_array($plans) && isset($plans['data']) && is_array($plans['data'])) {
            $plans = $plans['data'];
        }

        // Group plans by plan_key for tiered annual/monthly display
        $groupedPlans = [];
        if (is_array($plans) && !empty($plans)) {
            $grouped = collect($plans)->groupBy('plan_key')->map(function ($group, $planKey) {
                $first = $group->first();
                $monthly = $group->firstWhere('billing_period', 'monthly');
                $yearly = $group->firstWhere('billing_period', 'yearly');
                
                // Convert to array if needed
                $monthlyArray = is_object($monthly) ? $monthly->toArray() : (is_array($monthly) ? $monthly : null);
                $yearlyArray = is_object($yearly) ? $yearly->toArray() : (is_array($yearly) ? $yearly : null);
                $firstArray = is_object($first) ? $first->toArray() : (is_array($first) ? $first : []);
                
                // Calculate discount percentage for yearly
                $discountPercentage = null;
                if ($monthlyArray && $yearlyArray && isset($monthlyArray['currency'], $yearlyArray['currency'])
                    && $monthlyArray['currency'] === $yearlyArray['currency'] && $monthlyArray['price'] > 0) {
                    $yearlyMonthlyPrice = $yearlyArray['price'] / 12;
                    $discountPercentage = max(0, round((($monthlyArray['price'] - $yearlyMonthlyPrice) / $monthlyArray['price']) * 100));
                }
                
                return [
                    'plan_key' => $planKey,
                    'name' => $firstArray['name'] ?? '',
                    'monthly' => $monthlyArray,
                    'yearly' => $yearlyArray,
                    'metadata' => array_merge($firstArray['metadata'] ?? [], [
                        'discount_percentage' => $discountPercentage,
                    ]),
                ];
            })->values()->toArray();
            
            $groupedPlans = $grouped;
        }

        return Inertia::render('Pricing/Index', [
            'groupedPlans' => $groupedPlans,
        ]);
    }
}
