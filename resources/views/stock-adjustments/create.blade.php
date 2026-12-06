@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Stock Adjustment</h1>
    <a href="{{ route('branch-stocks.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">
        Branch Stocks
    </a>
</div>

<form method="POST" action="{{ route('stock-adjustments.store') }}" class="bg-white p-6 rounded-xl border border-slate-200 max-w-2xl space-y-5">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="adj_branch_id" class="block text-xs font-medium text-slate-600 mb-1">Branch</label>
            <select id="adj_branch_id" name="branch_id" required class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                <option value="">-- Select Branch --</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="adj_product_id" class="block text-xs font-medium text-slate-600 mb-1">Product</label>
            <select id="adj_product_id" name="product_id" required class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                <option value="">-- Select Product --</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="direction" class="block text-xs font-medium text-slate-600 mb-1">Adjustment Type</label>
            <select id="direction" name="direction" required class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                <option value="in" @selected(old('direction') === 'in')>Increase Stock (+ adjustment_in)</option>
                <option value="out" @selected(old('direction') === 'out')>Decrease Stock (- adjustment_out)</option>
            </select>
        </div>

        <div>
            <label for="adj_quantity" class="block text-xs font-medium text-slate-600 mb-1">Quantity</label>
            <input id="adj_quantity" type="number" step="0.01" min="0.01" name="quantity"
                   value="{{ old('quantity') }}" required class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm font-mono">
        </div>
    </div>

    <div class="rounded-lg bg-slate-50 border border-slate-200 px-4 py-2.5 text-xs text-slate-600">
        Current stock in branch: <span id="adj-current-stock" class="font-mono font-semibold text-slate-900">-</span>
    </div>

    <div>
        <label for="reason" class="block text-xs font-medium text-slate-600 mb-1">Reason / Notes</label>
        <input id="reason" type="text" name="reason" value="{{ old('reason') }}" placeholder="e.g. Damaged item, physical stock count"
               class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
    </div>

    <div class="flex justify-end gap-3 pt-2">
        <a href="{{ route('stock-movements.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancel</a>
        <button type="submit" class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800">
            Save Adjustment
        </button>
    </div>
</form>

<script>
    const adjStockMap = @json($stockMap);
    const adjBranch = document.getElementById('adj_branch_id');
    const adjProduct = document.getElementById('adj_product_id');
    const adjCurrent = document.getElementById('adj-current-stock');

    function updateAdjStock() {
        const bId = adjBranch.value;
        const pId = adjProduct.value;
        if (!bId || !pId) {
            adjCurrent.textContent = '-';
            return;
        }
        const key = `${bId}_${pId}`;
        const qty = Object.prototype.hasOwnProperty.call(adjStockMap, key) ? Number(adjStockMap[key]) : 0;
        adjCurrent.textContent = qty.toFixed(2);
    }

    adjBranch.addEventListener('change', updateAdjStock);
    adjProduct.addEventListener('change', updateAdjStock);
    updateAdjStock();
</script>
@endsection