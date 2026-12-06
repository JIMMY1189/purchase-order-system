@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">POS Sales Checkout</h1>
            <p class="text-sm text-slate-500">Select a branch and products to check live stock and calculate totals.</p>
        </div>
        <a href="{{ route('branch-stocks.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
            View Branch Stocks →
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('pos.store') }}" method="POST" id="pos-form" class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Branch <span class="text-red-500">*</span></label>
                <select name="branch_id" id="branch_id" required class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">-- Select Branch --</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>
                            {{ $branch->name }} ({{ $branch->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Invoice Number</label>
                <input type="text" name="invoice_number" value="{{ old('invoice_number', 'POS-' . now()->format('Ymd-His')) }}"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-2">
                <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Sale Items</h2>
                <button type="button" id="add-item-btn"
                        class="inline-flex items-center px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100">
                    + Add Item
                </button>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-lg">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-3 py-2.5 text-left font-medium">Product</th>
                            <th class="px-3 py-2.5 text-center font-medium">Available Stock</th>
                            <th class="px-3 py-2.5 text-right font-medium">Qty</th>
                            <th class="px-3 py-2.5 text-right font-medium">Unit Price</th>
                            <th class="px-3 py-2.5 text-right font-medium">Line Total</th>
                            <th class="px-3 py-2.5 text-center font-medium">Action</th>
                        </tr>
                    </thead>
                    <tbody id="pos-items-body" class="divide-y divide-slate-200 bg-white">
                        <tr class="pos-row">
                            <td class="px-3 py-2">
                                <select name="items[0][product_id]" class="product-select w-full rounded-lg border-slate-300 text-sm" required>
                                    <option value="">-- Select Product --</option>
                                    @foreach ($posProducts as $item)
                                        <option value="{{ $item['id'] }}" data-price="{{ $item['price'] }}">
                                            {{ $item['name'] }}{{ !empty($item['sku']) ? " ({$item['sku']})" : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="stock-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                    Select branch/product
                                </span>
                            </td>
                            <td class="px-3 py-2 text-right">
                                <input type="number" name="items[0][quantity]" min="0" step="any" value="1" required
                                       class="qty-input w-24 text-right rounded-lg border-slate-300 text-sm">
                            </td>
                            <td class="px-3 py-2 text-right">
                                <input type="number" name="items[0][unit_price]" min="0" step="0.01" value="0.00"
                                       class="price-input w-28 text-right rounded-lg border-slate-300 text-sm">
                            </td>
                            <td class="px-3 py-2 text-right font-semibold text-slate-800">
                                <span class="line-total">0.00</span>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <button type="button" class="remove-row text-xs text-red-600 hover:text-red-800 font-medium">Remove</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Notes</label>
            <textarea name="notes" rows="2" placeholder="Optional sale remarks..."
                      class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-4 border-t border-slate-200">
            <div id="stock-warning" class="text-xs font-medium text-red-600 hidden">
                One or more items exceed available branch stock.
            </div>
            <div class="ml-auto flex items-center gap-6">
                <div class="text-right">
                    <span class="text-xs uppercase tracking-wide text-slate-500 block">Grand Total</span>
                    <span id="grand-total" class="text-2xl font-bold text-slate-900">0.00</span>
                </div>
                <button type="submit" id="submit-pos-btn"
                        class="px-5 py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 disabled:opacity-50">
                    Complete Sale
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const stockMap = @json($stockMap);
    const branchSelect = document.getElementById('branch_id');
    const tbody = document.getElementById('pos-items-body');
    const addBtn = document.getElementById('add-item-btn');
    const grandTotalEl = document.getElementById('grand-total');
    const warningEl = document.getElementById('stock-warning');
    const submitBtn = document.getElementById('submit-pos-btn');
    let rowIndex = 1;

    function getAvailableStock(branchId, productId) {
        if (!branchId || !productId) return null;
        const branchStocks = stockMap[branchId] || {};
        return Number(branchStocks[productId] ?? 0);
    }

    function recalculate() {
        const branchId = branchSelect.value;
        let grandTotal = 0;
        let hasOverStock = false;

        tbody.querySelectorAll('.pos-row').forEach((row) => {
            const productSelect = row.querySelector('.product-select');
            const qtyInput = row.querySelector('.qty-input');
            const priceInput = row.querySelector('.price-input');
            const stockBadge = row.querySelector('.stock-badge');
            const lineTotalEl = row.querySelector('.line-total');

            const productId = productSelect.value;
            const qty = parseFloat(qtyInput.value) || 0;
            const price = parseFloat(priceInput.value) || 0;
            const lineTotal = qty * price;

            grandTotal += lineTotal;
            lineTotalEl.textContent = lineTotal.toFixed(2);

            const available = getAvailableStock(branchId, productId);
            if (available === null) {
                stockBadge.textContent = 'Select branch/product';
                stockBadge.className = 'stock-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600';
                qtyInput.classList.remove('border-red-500', 'bg-red-50');
            } else if (qty > available) {
                hasOverStock = true;
                stockBadge.textContent = `Insufficient (${available} left)`;
                stockBadge.className = 'stock-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700';
                qtyInput.classList.add('border-red-500', 'bg-red-50');
            } else {
                stockBadge.textContent = `${available} in stock`;
                stockBadge.className = 'stock-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700';
                qtyInput.classList.remove('border-red-500', 'bg-red-50');
            }
        });

        grandTotalEl.textContent = grandTotal.toFixed(2);
        warningEl.classList.toggle('hidden', !hasOverStock);
        submitBtn.disabled = hasOverStock;
    }

    tbody.addEventListener('change', (e) => {
        if (e.target.classList.contains('product-select')) {
            const selectedOption = e.target.selectedOptions[0];
            const row = e.target.closest('.pos-row');
            const priceInput = row.querySelector('.price-input');
            const defaultPrice = parseFloat(selectedOption?.dataset?.price || 0);
            priceInput.value = defaultPrice.toFixed(2);
        }
        recalculate();
    });

    tbody.addEventListener('input', (e) => {
        if (e.target.classList.contains('qty-input') || e.target.classList.contains('price-input')) {
            recalculate();
        }
    });

    tbody.addEventListener('click', (e) => {
        if (e.target.classList.contains('remove-row')) {
            const rows = tbody.querySelectorAll('.pos-row');
            if (rows.length > 1) {
                e.target.closest('.pos-row').remove();
                recalculate();
            }
        }
    });

    branchSelect.addEventListener('change', recalculate);

    addBtn.addEventListener('click', () => {
        const firstRow = tbody.querySelector('.pos-row');
        const newRow = firstRow.cloneNode(true);

        newRow.querySelectorAll('select, input').forEach((el) => {
            el.name = el.name.replace(/\[\d+\]/, `[${rowIndex}]`);
            if (el.classList.contains('qty-input')) el.value = 1;
            else if (el.classList.contains('price-input')) el.value = '0.00';
            else el.value = '';
        });

        newRow.querySelector('.stock-badge').textContent = 'Select branch/product';
        newRow.querySelector('.stock-badge').className = 'stock-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600';
        newRow.querySelector('.line-total').textContent = '0.00';
        tbody.appendChild(newRow);
        rowIndex++;
        recalculate();
    });

    recalculate();
});
</script>
@endsection