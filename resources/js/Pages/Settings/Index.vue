<template>
    <AuthenticatedLayout>
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <div class="px-4 py-6 sm:px-0">
                <h1 class="text-3xl font-bold text-gray-900 mb-6">Settings</h1>
                <div v-if="$page.props.flash?.success" class="mb-4 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded">{{ $page.props.flash.success }}</div>
                <div v-if="$page.props.errors?.settings" class="mb-4 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">{{ $page.props.errors.settings }}</div>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="bg-white shadow rounded-lg p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-xl font-semibold text-gray-900">API Configuration</h2>
                            <span v-if="apiConnectionStatus" class="px-3 py-1 rounded-full text-sm font-medium">{{ getStatusText(apiConnectionStatus.status) }}</span>
                        </div>
                        <p
                            v-if="apiConnectionStatus?.status === 'connected'"
                            class="text-sm text-green-700 mb-6"
                        >
                            Tenant App veza je aktivna.
                        </p>
                        <p
                            v-else
                            class="text-sm text-amber-700 mb-6"
                        >
                            Tenant App URL i API token podešavaju se isključivo u .env fajlu aplikacije.
                        </p>
                        <div class="mb-6 flex items-center gap-4">
                            <button
                                type="button"
                                @click="testConnection"
                                :disabled="testingConnection"
                                class="bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-4 rounded disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                {{ testingConnection ? 'Testing...' : 'Test Connection' }}
                            </button>
                            <span
                                v-if="connectionTestResult"
                                :class="connectionTestResult.success ? 'text-green-600' : 'text-red-600'"
                                class="text-sm font-medium"
                            >
                                {{ connectionTestResult.success ? '✓ ' : '✗ ' }}{{ connectionTestResult.message }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="tenant_app_timeout" class="block text-sm font-medium text-gray-700 mb-1">Timeout (seconds)</label>
                                <input id="tenant_app_timeout" v-model.number="tenantAppTimeout" type="number" min="1" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3" />
                                <p class="mt-1 text-xs text-gray-500">{{ getDescription('tenant_app_timeout') }}</p>
                            </div>
                            <div>
                                <label for="tenant_app_retry_attempts" class="block text-sm font-medium text-gray-700 mb-1">Retry Attempts</label>
                                <input id="tenant_app_retry_attempts" v-model.number="tenantAppRetryAttempts" type="number" min="0" max="10" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3" />
                                <p class="mt-1 text-xs text-gray-500">{{ getDescription('tenant_app_retry_attempts') }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white shadow rounded-lg p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">General Settings</h2>
                        <div class="space-y-4">
                            <div>
                                <label for="app_name" class="block text-sm font-medium text-gray-700 mb-1">Application Name</label>
                                <input id="app_name" v-model="appName" type="text" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3" />
                                <p class="mt-1 text-xs text-gray-500">{{ getDescription('app_name') }}</p>
                            </div>
                            <div>
                                <label for="items_per_page" class="block text-sm font-medium text-gray-700 mb-1">Items Per Page</label>
                                <input id="items_per_page" v-model.number="itemsPerPage" type="number" min="5" max="100" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3" />
                                <p class="mt-1 text-xs text-gray-500">{{ getDescription('items_per_page') }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" :disabled="form.processing" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded disabled:opacity-50 disabled:cursor-not-allowed">
                            <span v-if="form.processing">Saving...</span>
                            <span v-else>Save Settings</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Pages/Layouts/AuthenticatedLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useRoute } from '@/composables/useRoute';

const { route } = useRoute();
const props = defineProps({
    groups: { type: Object, default: () => ({}) },
    apiConnectionStatus: { type: Object, default: null },
});
const allSettings = computed(() => Object.values(props.groups).flat().map((setting) => ({ key: setting.key, value: setting.value })));
const form = useForm({ settings: allSettings.value });
const testingConnection = ref(false);
const connectionTestResult = ref(null);

const getSetting = (key) => {
    const setting = form.settings.find((item) => item.key === key);
    if (!setting) {
        form.settings.push({ key, value: '' });
        return form.settings.find((item) => item.key === key);
    }
    return setting;
};

const settingValue = (key) => computed({
    get: () => getSetting(key)?.value || '',
    set: (value) => { getSetting(key).value = value; },
});

const tenantAppTimeout = settingValue('tenant_app_timeout');
const tenantAppRetryAttempts = settingValue('tenant_app_retry_attempts');
const appName = settingValue('app_name');
const itemsPerPage = settingValue('items_per_page');

const getDescription = (key) => {
    const setting = Object.values(props.groups).flat().find((item) => item.key === key);
    return setting?.description || '';
};

const getStatusText = (status) => ({
    connected: 'Connected',
    disconnected: 'Disconnected',
    error: 'Error',
    not_configured: 'Not Configured',
}[status] || 'Unknown');

const testConnection = async () => {
    if (testingConnection.value) return;

    testingConnection.value = true;
    connectionTestResult.value = null;

    try {
        const response = await window.axios.post(route('system.test-connection'));
        connectionTestResult.value = {
            success: response.data.success,
            message: response.data.message,
        };
    } catch (error) {
        connectionTestResult.value = {
            success: false,
            message: error.response?.data?.message || 'API connection failed.',
        };
    } finally {
        testingConnection.value = false;
    }
};

const submit = () => form.put(route('settings.update'));
</script>
