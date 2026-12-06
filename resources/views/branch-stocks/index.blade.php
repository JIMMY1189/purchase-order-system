@extends('layouts.app')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold">Branch Stock Overview</h1>
        <p class="text-xs text-slate-500 mt-0.5">Live stock balances and estimated valuation per branch</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('pos.create') }}" class="rounded-lg bg-emerald-600 text-white px-4 py-2 text-sm font-medium hover:bg-emerald-700">
            + POS Checkout
        </a>
        <a href="{{ route('stock-adjustments.create') }}" class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800">
            + Stock Adjustment
        </a>
    </div>
</div>

<form method="GET" action="{{ route('branch-stocks.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
    <select name="branch_id" class="rounded-lg border-slate-300 border px-3 py-2 text-sm">
        <option value="">All Branches</option>
        @foreach ($branches as $branch)
            <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
        @endforeach
    </select>

    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search product name or SKU..."
           class="rounded-lg border-slate-300 border px-3 py-2 text-sm">

    <div class="flex gap-2">
        <button type="submit" class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800">Filter</button>
        <a href="{{ route('branch-stocks.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Reset</a>
    </div>
</form>

@php
    $totalUnits = $stocks->sum(fn ($s) => (float) $s->quantity);
    $totalValue = $stocks->sum(fn ($s) => (float) $s->quantity * (float) ($s->product->unit_cost ?? 0));
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
    <div class="bg-white p-4 rounded-xl border border-slate-200">
        <div class="text-xs text-slate-500">Total Stock Quantity</div>
        <div class="text-2xl font-bold font-mono text-slate-900 mt-1">{{ number_format($totalUnits, 2) }}</div>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200">
        <div class="text-xs text-slate-500">Estimated Stock Value (at Unit Cost)</div>
        <div class="text-2xl font-bold font-mono text-emerald-700 mt-1">{{ number_format($totalValue, 2) }}</div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
            <tr>
                <th class="py-3 px-4">Branch</th>
                <th class="py-3 px-4">Product</th>
                <th class="py-3 px-4">SKU</th>
                <th class="py-3 px-4 text-right">Available Qty</th>
                <th class="py-3 px-4 text-right">Unit Cost</th>
                <th class="py-3 px-4 text-right">Stock Value</th>
                <th class="py-3 px-4 text-center">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($stocks as $stock)
                @php
                    $qty = (float) $stock->quantity;
                    $cost = (float) ($stock->product->unit_cost ?? 0);
                    $val = $qty * $cost;
                    $reorder = (float) ($stock->product->reorder_level ?? 5);
                @endphp
                <tr>
                    <td class="py-3 px-4 font-medium">{{ $stock->branch->name ?? ('Branch #' . $stock->branch_id) }}</td>
                    <td class="py-3 px-4">{{ $stock->product->name ?? ('Product #' . $stock->product_id) }}</td>
                    <td class="py-3 px-4 font-mono text-xs text-slate-500">{{ $stock->product->sku ?? '-' }}</td>
                    <td class="py-3 px-4 text-right font-mono font-semibold">{{ number_format($qty, 2) }}</td>
                    <td class="py-3 px-4 text-right font-mono">{{ number_format($cost, 2) }}</td>
                    <td class="py-3 px-4 text-right font-mono">{{ number_format($val, 2) }}</td>
                    <td class="py-3 px-4 text-center">
                        @if ($qty <= 0)
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium bg-rose-100 text-rose-800">Out of Stock</span>
                        @elseif ($qty <= $reorder)
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium bg-amber-100 text-amber-800">Low Stock</span>
                        @else
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium bg-emerald-100 text-emerald-800">Healthy</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-6 px-4 text-center text-slate-500">No branch stock records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection