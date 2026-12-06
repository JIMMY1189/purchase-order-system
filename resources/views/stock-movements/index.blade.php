@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6 space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Stock Movement Ledger</h1>
            <p class="text-sm text-slate-500">Audit trail of all inventory inflows, transfers, POS sales, and adjustments.</p>
        </div>
        <span class="text-xs font-medium text-slate-500">
            Showing {{ $movements->total() }} {{ Str::plural('record', $movements->total()) }}
        </span>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Matching Movements</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($totalMovements) }}</p>
            <p class="mt-1 text-xs text-slate-400">Filtered ledger entries</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Stock Inflows</p>
            <p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format($inflowCount) }}</p>
            <p class="mt-1 text-xs text-slate-400">GRN, Transfer In, Adj In</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-600">Stock Outflows</p>
            <p class="mt-1 text-2xl font-bold text-amber-700">{{ number_format($outflowCount) }}</p>
            <p class="mt-1 text-xs text-slate-400">POS Sale, Transfer Out, Adj Out</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">POS Sales</p>
            <p class="mt-1 text-2xl font-bold text-indigo-700">{{ number_format($posSaleCount) }}</p>
            <p class="mt-1 text-xs text-slate-400">Retail checkout deductions</p>
        </div>
    </div>

    {{-- Quick Filter Chips --}}
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($quickChips as $chipKey => $chipLabel)
            @php
                $isActive = ($type === $chipKey);
                $chipUrl = route('stock-movements.index', array_filter([
                    'branch_id' => request('branch_id'),
                    'product_id' => request('product_id'),
                    'from_date' => request('from_date'),
                    'to_date' => request('to_date'),
                    'type' => $chipKey !== '' ? $chipKey : null,
                ]));
            @endphp
            <a href="{{ $chipUrl }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $isActive ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 hover:text-slate-900' }}">
                {{ $chipLabel }}
            </a>
        @endforeach
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('stock-movements.index') }}"
          class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
        @if ($type !== '')
            <input type="hidden" name="type" value="{{ $type }}">
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Branch</label>
                <select name="branch_id" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">All Branches</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Product</label>
                <select name="product_id" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">All Products</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected(request('product_id') == $product->id)>
                            {{ $product->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">From Date</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}"
                       class="w-full rounded-lg border-slate-300 text-sm">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">To Date</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}"
                       class="w-full rounded-lg border-slate-300 text-sm">
            </div>
        </div>

        @php
            $hasActiveFilters = $type !== '' || collect(request()->only(['branch_id', 'product_id', 'from_date', 'to_date']))->filter()->isNotEmpty();
        @endphp

        <div class="mt-4 flex items-center justify-end gap-2">
            @if ($hasActiveFilters)
                <a href="{{ route('stock-movements.index') }}"
                   class="px-3.5 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">
                    Reset Filters
                </a>
            @endif
            <button type="submit"
                    class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">
                Apply Filters
            </button>
        </div>
    </form>

    {{-- Ledger Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        @if ($movements->isEmpty())
            <div class="p-10 text-center space-y-2">
                <p class="text-sm font-semibold text-slate-700">No stock movements found</p>
                <p class="text-xs text-slate-500">Try adjusting or resetting your active filter criteria.</p>
                <div class="pt-2">
                    <a href="{{ route('stock-movements.index') }}"
                       class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium hover:bg-slate-200">
                        Clear All Filters
                    </a>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium">Date & Time</th>
                            <th class="px-4 py-3 text-left font-medium">Branch</th>
                            <th class="px-4 py-3 text-left font-medium">Product</th>
                            <th class="px-4 py-3 text-left font-medium">Type</th>
                            <th class="px-4 py-3 text-right font-medium">Qty Change</th>
                            <th class="px-4 py-3 text-left font-medium">Notes / Reference</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($movements as $movement)
                            @php
                                $isIn = in_array($movement->type, ['grn_in', 'transfer_in', 'adjustment_in'], true);
                                $qty = $movement->quantity_change ?? $movement->quantity ?? 0;
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                    {{ $movement->created_at?->format('Y-m-d H:i') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-medium text-slate-800">
                                    {{ $movement->branch->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-slate-700">
                                    {{ $movement->product->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $isIn ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $movementTypes[$movement->type] ?? $movement->type }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-semibold {{ $isIn ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ $isIn ? '+' : '-' }}{{ abs((float) $qty) }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500">
                                    {{ $movement->notes ?? ($movement->reference_type ? class_basename($movement->reference_type) . ' #' . $movement->reference_id : '-') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($movements->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
                    {{ $movements->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection