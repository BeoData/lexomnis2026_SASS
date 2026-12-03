<?php

namespace App\Http\Controllers;

use App\Services\SubscriptionApiService;
use App\Models\Setting;
use App\Support\TenantAppUrl;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CheckoutController extends Controller
{
    protected SubscriptionApiService $apiService;

    public function __construct(SubscriptionApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    public function index(Request $request, $plan)
    {
        if ($request->user()->isClient() && $request->boolean('schedule') && ctype_digit((string) $plan)) {
            $coreUrl = TenantAppUrl::normalize(Setting::getByKey('tenant_app_url') ?: config('services.tenant_app.url'));
            $url = rtrim($coreUrl, '/').'/plans/schedule/'.$plan;

            return $request->header('X-Inertia') ? Inertia::location($url) : redirect()->away($url);
        }

        $plansResponse = $this->apiService->getPlans();
        $payload = $plansResponse['success'] ? $plansResponse['data'] : [];
        $plans = collect($payload['data'] ?? $payload);
        $requestedPlan = $plans->firstWhere('id', $plan);
        $requestedPeriod = $requestedPlan['billing_period'] ?? 'monthly';
        $billingPeriod = $request->query('period', $requestedPeriod);
        $selectedPlan = $requestedPlan;

        if ($requestedPlan && $billingPeriod !== $requestedPeriod) {
            $selectedPlan = $plans->where('plan_key', $requestedPlan['plan_key'])->firstWhere('billing_period', $billingPeriod);
        }

        if (!$selectedPlan) {
            return redirect()->route('pricing')
                ->with('error', 'Plan not found');
        }

        return Inertia::render('Checkout/Index', [
            'plan' => $selectedPlan,
            'billingPeriod' => $billingPeriod,
        ]);
    }

    public function process(Request $request)
    {
        $validated = $request->validate([
            'plan_id' => 'required|integer',
            'payment_method' => 'required|in:stripe,paypal,manual',
            'billing_period' => 'required|in:monthly,yearly',
            'success_url' => 'nullable|url',
            'cancel_url' => 'nullable|url',
        ]);

        $validated['success_url'] = $validated['success_url'] ?? route('checkout.success');
        $validated['cancel_url'] = $validated['cancel_url'] ?? route('checkout.cancel');

        $response = $this->apiService->createCheckout($validated);

        if (!$response['success']) {
            return back()->withErrors([
                'error' => $response['error'] ?? 'Failed to create checkout session',
            ]);
        }

        // Redirect to payment provider or return checkout data
        $checkoutData = $response['data']['data'] ?? $response['data'] ?? [];
        
        if (isset($checkoutData['checkout_url'])) {
            return \Inertia\Inertia::location($checkoutData['checkout_url']);
        }

        return back()->with('checkout_data', $checkoutData);
    }

    public function success(Request $request)
    {
        return Inertia::render('Checkout/Success');
    }

    /**
     * Proxy Stripe session confirmation to the Core App API.
     * Called from the Success page via axios.
     */
    public function confirm(Request $request)
    {
        $sessionId = $request->input('session_id');

        if (!$sessionId) {
            return response()->json(['success' => false, 'error' => 'Missing session_id'], 422);
        }

        // Delegate to Core App — TenantAppApiService handles auth token + retry
        $apiService = app(\App\Services\TenantAppApiService::class);
        $result = $apiService->confirmStripeCheckoutSession($sessionId);

        return response()->json($result);
    }

    public function cancel(Request $request)
    {
        return Inertia::render('Checkout/Cancel');
    }
}
