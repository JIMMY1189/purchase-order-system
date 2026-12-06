@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Branch Stock Transfer</h1>
    <a href="{{ route('stock-movements.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">
        View Stock Ledger
    </a>
</div>

<form method="POST" action="{{ route('stock-transfers.store') }}" class="bg-white p-6 rounded-xl border border-slate-200 max-w-2xl space-y-5">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="from_branch_id" class="block text-xs font-medium text-slate-600 mb-1">From Branch (Source)</label>
            <select id="from_branch_id" name="from_branch_id" required
                    class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                <option value="">-- Select Source Branch --</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(old('from_branch_id') == $branch->id)>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="to_branch_id" class="block text-xs font-medium text-slate-600 mb-1">To Branch (Destination)</label>
            <select id="to_branch_id" name="to_branch_id" required
                    class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                <option value="">-- Select Destination Branch --</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(old('to_branch_id') == $branch->id)>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="product_id" class="block text-xs font-medium text-slate-600 mb-1">Product</label>
            <select id="product_id" name="product_id" required
                    class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                <option value="">-- Select Product --</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>
                        {{ $product->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="quantity" class="block text-xs font-medium text-slate-600 mb-1">Transfer Quantity</label>
            <input id="quantity" type="number" step="0.01" min="0.01" name="quantity"
                   value="{{ old('quantity') }}" required
                   class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm font-mono">
        </div>
    </div>

    <div id="available-stock-box" class="rounded-lg bg-slate-50 border border-slate-200 px-4 py-2.5 text-xs text-slate-600">
        Available stock in selected source branch: <span id="available-stock-value" class="font-mono font-semibold text-slate-900">-</span>
    </div>

    <div>
        <label for="notes" class="block text-xs font-medium text-slate-600 mb-1">Notes</label>
        <input id="notes" type="text" name="notes" value="{{ old('notes') }}" placeholder="Optional transfer notes"
               class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
    </div>

    <div class="flex justify-end gap-3 pt-2">
        <a href="{{ route('stock-movements.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">
            Cancel
        </a>
        <button type="submit" class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800">
            Transfer Stock
        </button>
    </div>
</form>

<script>
    const stockMap = @json($stockMap);
    const fromSelect = document.getElementById('from_branch_id');
    const productSelect = document.getElementById('product_id');
    const stockValueEl = document.getElementById('available-stock-value');

    function updateAvailableStock() {
        const bId = fromSelect.value;
        const pId = productSelect.value;
        if (!bId || !pId) {
            stockValueEl.textContent = '-';
            return;
        }
        const key = `${bId}_${pId}`;
        const qty = Object.prototype.hasOwnProperty.call(stockMap, key) ? Number(stockMap[key]) : 0;
        stockValueEl.textContent = qty.toFixed(2);
    }

    fromSelect.addEventListener('change', updateAvailableStock);
    productSelect.addEventListener('change', updateAvailableStock);
    updateAvailableStock();
</script>
@endsection