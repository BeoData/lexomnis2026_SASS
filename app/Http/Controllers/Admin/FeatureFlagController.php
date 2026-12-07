<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TenantAppApiService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FeatureFlagController extends Controller
{
    protected TenantAppApiService $apiService;

    public function __construct(TenantAppApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    public function index(Request $request)
    {
        $filters = $request->only(['tenant_id', 'is_active', 'search']);
        $apiFilters = [];

        if ($request->filled('tenant_id')) {
            $apiFilters['firm_id'] = (int) $request->input('tenant_id');
        }

        if ($request->has('is_active') && $request->input('is_active') !== '') {
            $apiFilters['enabled'] = $request->boolean('is_active');
        }

        $response = $this->apiService->getFeatureFlags($apiFilters);

        if (!$response['success']) {
            return back()->withErrors(['error' => $response['error'] ?? 'Failed to fetch feature flags']);
        }

        $featureFlags = collect($response['data'] ?? [])
            ->filter(function (array $flag) use ($request): bool {
                $search = trim((string) $request->input('search', ''));

                return $search === ''
                    || str_contains(strtolower((string) ($flag['name'] ?? '')), strtolower($search))
                    || str_contains(strtolower((string) ($flag['key'] ?? '')), strtolower($search));
            })
            ->map(fn (array $flag): array => $this->normalizeFlag($flag))
            ->values()
            ->all();

        return Inertia::render('FeatureFlags/Index', [
            'featureFlags' => $featureFlags,
            'pagination' => [],
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return Inertia::render('FeatureFlags/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'key' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'tenant_id' => 'nullable|integer',
            'environment' => 'required|in:all,production,staging,development',
        ]);

        // Map fields to API format
        $apiData = [
            'name' => $validated['name'],
            'key' => $validated['key'],
            'description' => $validated['description'] ?? null,
            'enabled' => $validated['is_active'] ?? false,
            'firm_id' => $validated['tenant_id'] ?? null,
            'is_global' => empty($validated['tenant_id']),
            'environment' => $validated['environment'] ?? 'all',
        ];

        $response = $this->apiService->createFeatureFlag($apiData);

        if (!$response['success']) {
            return back()->withErrors(['error' => $response['error'] ?? 'Failed to create feature flag'])->withInput();
        }

        return redirect()->route('feature-flags.index')
            ->with('success', 'Feature flag created successfully');
    }

    public function show(string $id)
    {
        $response = $this->apiService->getFeatureFlag((int) $id);

        if (!$response['success']) {
            return back()->withErrors(['error' => $response['error'] ?? 'Feature flag not found']);
        }

        $featureFlag = $response['data'] ?? null;

        if (!$featureFlag) {
            return back()->withErrors(['error' => 'Feature flag not found']);
        }

        return Inertia::render('FeatureFlags/Show', [
            'featureFlag' => $this->normalizeFlag($featureFlag),
        ]);
    }

    public function edit(string $id)
    {
        $response = $this->apiService->getFeatureFlag((int) $id);

        if (!$response['success']) {
            return back()->withErrors(['error' => $response['error'] ?? 'Feature flag not found']);
        }

        $featureFlag = $response['data'] ?? null;

        if (!$featureFlag) {
            return back()->withErrors(['error' => 'Feature flag not found']);
        }

        return Inertia::render('FeatureFlags/Edit', [
            'featureFlag' => $this->normalizeFlag($featureFlag),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'key' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'tenant_id' => 'nullable|integer',
            'environment' => 'sometimes|in:all,production,staging,development',
        ]);

        // Map fields to API format
        $apiData = [];
        if (isset($validated['name'])) {
            $apiData['name'] = $validated['name'];
        }
        if (isset($validated['key'])) {
            $apiData['key'] = $validated['key'];
        }
        if (isset($validated['description'])) {
            $apiData['description'] = $validated['description'];
        }
        if (isset($validated['is_active'])) {
            $apiData['enabled'] = $validated['is_active'];
        }
        if (array_key_exists('tenant_id', $validated)) {
            $apiData['firm_id'] = $validated['tenant_id'];
            $apiData['is_global'] = empty($validated['tenant_id']);
        }
        if (isset($validated['environment'])) {
            $apiData['environment'] = $validated['environment'];
        }

        $response = $this->apiService->updateFeatureFlag((int) $id, $apiData);

        if (!$response['success']) {
            return back()->withErrors(['error' => $response['error'] ?? 'Failed to update feature flag'])->withInput();
        }

        return redirect()->route('feature-flags.show', $id)
            ->with('success', 'Feature flag updated successfully');
    }

    public function destroy(string $id)
    {
        $response = $this->apiService->deleteFeatureFlag((int) $id);

        if (! $response['success']) {
            return back()->withErrors(['error' => $response['error'] ?? 'Failed to delete feature flag']);
        }

        return redirect()->route('feature-flags.index')
            ->with('success', 'Feature flag deleted successfully');
    }

    private function normalizeFlag(array $flag): array
    {
        $flag['is_active'] = (bool) ($flag['enabled'] ?? $flag['is_active'] ?? false);
        $flag['tenant_id'] = $flag['firm_id'] ?? $flag['tenant_id'] ?? null;

        return $flag;
    }
}
