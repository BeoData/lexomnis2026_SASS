@extends('admin.layout')

@section('title', 'Edit Plan - ' . config('app.name'))

@section('content')
<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    <div class="px-4 py-6 sm:px-0">
        <div class="mb-6">
            <a href="{{ route('plans.show', $plan['id']) }}" class="text-blue-600 hover:text-blue-800 text-sm">← Back to Plan</a>
        </div>

        <h1 class="text-3xl font-bold text-gray-900 mb-6">Edit Plan</h1>

        <div class="bg-white shadow rounded-lg p-6">
            <form method="POST" action="{{ route('plans.update', $plan['id']) }}">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-6">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $plan['name'] ?? '') }}" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 @error('name') border-red-300 @enderror" />
                        @error('name')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                        <textarea id="description" name="description" rows="3" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">{{ old('description', $plan['description'] ?? '') }}</textarea>
                    </div>

                    <div>
                        <label for="plan_key" class="block text-sm font-medium text-gray-700">Plan Key *</label>
                        <input id="plan_key" name="plan_key" type="text" required value="{{ old('plan_key', $plan['plan_key'] ?? '') }}" placeholder="easystart, essentials, advanced, expand" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 @error('plan_key') border-red-300 @enderror" />
                        <p class="mt-1 text-xs text-gray-500">Unique key for grouping monthly/yearly plans (e.g., "easystart", "essentials")</p>
                        @error('plan_key')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="price" class="block text-sm font-medium text-gray-700">Total price per billing period</label>
                            <input id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $plan['price'] ?? 0) }}" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 @error('price') border-red-300 @enderror" />
                            @error('price')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label for="billing_cycle" class="block text-sm font-medium text-gray-700">Billing Cycle</label>
                            <select id="billing_cycle" name="billing_cycle" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                @php
                                    $billingCycle = old('billing_cycle', $plan['billing_cycle'] ?? $plan['billing_period'] ?? 'monthly');
                                @endphp
                                <option value="monthly" {{ $billingCycle === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                <option value="yearly" {{ $billingCycle === 'yearly' ? 'selected' : '' }}>Yearly</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="flex items-center">
                            <input name="is_active" type="checkbox" value="1" {{ old('is_active', $plan['is_active'] ?? true) ? 'checked' : '' }} class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" />
                            <span class="ml-2 text-sm text-gray-700">Active</span>
                        </label>
                    </div>

                    <div>
                        <label class="flex items-center">
                            <input name="is_visible_to_customers" type="checkbox" value="1" {{ old('is_visible_to_customers', $plan['is_visible_to_customers'] ?? true) ? 'checked' : '' }} class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" />
                            <span class="ml-2 text-sm text-gray-700">Visible to Customers</span>
                        </label>
                        <p class="mt-1 text-xs text-gray-500">Uncheck to make this plan visible only to administrators (e.g., Trial plans)</p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-3">
                    <a href="{{ route('plans.show', $plan['id']) }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium py-2 px-4 rounded">Cancel</a>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded">Update Plan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

