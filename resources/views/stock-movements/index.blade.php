@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Stock Movement Ledger</h1>
    <a href="{{ route('stock-transfers.create') }}" class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800">
        + Transfer Stock
    </a>
</div>

<form method="GET" action="{{ route('stock-movements.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
    <select name="branch_id" class="rounded-lg border-slate-300 border px-3 py-2 text-sm">
        <option value="">All Branches</option>
        @foreach ($branches as $branch)
            <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
        @endforeach
    </select>

    <select name="product_id" class="rounded-lg border-slate-300 border px-3 py-2 text-sm">
        <option value="">All Products</option>
        @foreach ($products as $product)
            <option value="{{ $product->id }}" @selected(request('product_id') == $product->id)>{{ $product->name }}</option>
        @endforeach
    </select>

    <select name="type" class="rounded-lg border-slate-300 border px-3 py-2 text-sm">
        <option value="">All Movement Types</option>
        <option value="grn_in" @selected(request('type') === 'grn_in')>grn_in</option>
        <option value="transfer_out" @selected(request('type') === 'transfer_out')>transfer_out</option>
        <option value="transfer_in" @selected(request('type') === 'transfer_in')>transfer_in</option>
    </select>

    <div class="flex gap-2">
        <button type="submit" class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800">Filter</button>
        <a href="{{ route('stock-movements.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Reset</a>
    </div>
</form>

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
            <tr>
                <th class="py-3 px-4">#</th>
                <th class="py-3 px-4">Date</th>
                <th class="py-3 px-4">Branch</th>
                <th class="py-3 px-4">Product</th>
                <th class="py-3 px-4">Type</th>
                <th class="py-3 px-4 text-right">Qty Change</th>
                <th class="py-3 px-4 text-right">Unit Cost</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($movements as $m)
                @php $qty = (float) $m->quantity_change; @endphp
                <tr>
                    <td class="py-3 px-4 font-mono text-xs">{{ $m->id }}</td>
                    <td class="py-3 px-4">{{ $m->created_at }}</td>
                    <td class="py-3 px-4">{{ $m->branch->name ?? $m->branch_id }}</td>
                    <td class="py-3 px-4">{{ $m->product->name ?? $m->product_id }}</td>
                    <td class="py-3 px-4 font-mono text-xs">{{ $m->type }}</td>
                    <td class="py-3 px-4 text-right font-mono font-semibold {{ $qty >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                        {{ $qty >= 0 ? '+' : '' }}{{ number_format($qty, 2) }}
                    </td>
                    <td class="py-3 px-4 text-right font-mono">
                        {{ $m->unit_cost !== null ? number_format((float) $m->unit_cost, 2) : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-6 px-4 text-center text-slate-500">No stock movements recorded.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $movements->links() }}
</div>
@endsection