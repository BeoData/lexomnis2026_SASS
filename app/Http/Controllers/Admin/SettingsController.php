<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\TenantAppApiService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SettingsController extends Controller
{
    public function index(TenantAppApiService $apiService)
    {
        $groups = [
            'api' => Setting::where('group', 'api')
                ->whereNotIn('key', ['tenant_app_url', 'tenant_app_api_token'])
                ->get(),
            'general' => Setting::where('group', 'general')->get(),
        ];

        // Check API connection status
        $apiConnectionStatus = $this->checkApiConnection($apiService);

        return Inertia::render('Settings/Index', [
            'groups' => $groups,
            'apiConnectionStatus' => $apiConnectionStatus,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'nullable',
        ]);

        $envOnlyKeys = ['tenant_app_url', 'tenant_app_api_token'];
        $settings = collect($validated['settings'])
            ->reject(fn (array $settingData) => in_array($settingData['key'], $envOnlyKeys, true));

        foreach ($settings as $settingData) {
            $key = $settingData['key'];
            $value = $settingData['value'] ?? '';

            // Get existing setting to preserve group/type/etc if it exists
            $existing = Setting::where('key', $key)->first();

            Setting::set(
                $key,
                $value,
                $existing->type ?? 'string',
                $existing->group ?? 'general',
                $existing->description ?? null,
                $existing->is_encrypted ?? false
            );
        }

        return redirect()->route('settings.index')
            ->with('success', 'Settings updated successfully');
    }

    /**
     * Check API connection status using current settings
     */
    protected function checkApiConnection(TenantAppApiService $apiService): array
    {
        $response = $apiService->getSystemHealth();

        if ($response['success'] ?? false) {
            return [
                'connected' => true,
                'status' => 'connected',
                'message' => 'API connection successful',
            ];
        }

        if (($response['error'] ?? null) === 'API token is not configured. Set TENANT_APP_API_TOKEN in .env.') {
            return [
                'connected' => false,
                'status' => 'not_configured',
                'message' => $response['error'],
            ];
        }

        return [
            'connected' => false,
            'status' => 'disconnected',
            'message' => $response['error'] ?? 'Connection failed',
        ];
    }
}
