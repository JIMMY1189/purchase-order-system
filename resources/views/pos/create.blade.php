@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">POS Checkout</h1>
    <a href="{{ route('branch-stocks.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">
        Branch Stocks
    </a>
</div>

<form method="POST" action="{{ route('pos.store') }}" class="bg-white p-6 rounded-xl border border-slate-200 space-y-6">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label for="pos_branch_id" class="block text-xs font-medium text-slate-600 mb-1">Selling Branch</label>
            <select id="pos_branch_id" name="branch_id" required class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                <option value="">-- Select Branch --</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="invoice_number" class="block text-xs font-medium text-slate-600 mb-1">Receipt / Invoice #</label>
            <input id="invoice_number" type="text" name="invoice_number"
                   value="{{ old('invoice_number', 'POS-' . now()->format('Ymd-His')) }}"
                   class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm font-mono">
        </div>

        <div>
            <label for="pos_notes" class="block text-xs font-medium text-slate-600 mb-1">Notes</label>
            <input id="pos_notes" type="text" name="notes" value="{{ old('notes') }}" placeholder="Optional remarks"
                   class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
        </div>
    </div>

    <div class="border border-slate-200 rounded-lg overflow-hidden">
        <div class="bg-slate-50 px-4 py-2.5 border-b border-slate-200 flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">Sale Items</span>
            <button type="button" id="add-pos-row" class="rounded bg-slate-900 text-white px-3 py-1 text-xs font-medium hover:bg-slate-800">
                + Add Item
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left" id="pos-table">
                <thead class="bg-slate-50/60 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="py-2.5 px-4">Product</th>
                        <th class="py-2.5 px-4 text-right w-32">Branch Stock</th>
                        <th class="py-2.5 px-4 text-right w-32">Sale Qty</th>
                        <th class="py-2.5 px-4 text-right w-36">Unit Price</th>
                        <th class="py-2.5 px-4 text-right w-36">Line Total</th>
                        <th class="py-2.5 px-4 text-center w-20">Remove</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="pos-tbody">
                    <tr class="pos-row">
                        <td class="py-2.5 px-4">
                            <select name="items[0][product_id]" required class="pos-product w-full rounded border-slate-300 border px-2.5 py-1.5 text-sm">
                                <option value="">-- Select Product --</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" data-price="{{ $product->price ?? $product->unit_cost ?? 0 }}">
                                        {{ $product->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td class="py-2.5 px-4 text-right font-mono pos-avail text-slate-600">-</td>
                        <td class="py-2.5 px-4">
                            <input type="number" step="0.01" min="0" name="items[0][quantity]" value="1" required
                                   class="pos-qty w-full text-right rounded border-slate-300 border px-2.5 py-1.5 font-mono text-sm">
                        </td>
                        <td class="py-2.5 px-4">
                            <input type="number" step="0.01" min="0" name="items[0][unit_price]" value="0"
                                   class="pos-price w-full text-right rounded border-slate-300 border px-2.5 py-1.5 font-mono text-sm">
                        </td>
                        <td class="py-2.5 px-4 text-right font-mono pos-line-total">0.00</td>
                        <td class="py-2.5 px-4 text-center">
                            <button type="button" class="pos-remove text-rose-600 hover:text-rose-800 text-xs font-medium">Remove</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex items-center justify-between pt-2">
        <div class="text-base font-mono">
            Grand Total: <strong id="pos-grand-total" class="text-emerald-700">0.00</strong>
        </div>
        <button type="submit" class="rounded-lg bg-emerald-600 text-white px-5 py-2.5 text-sm font-medium hover:bg-emerald-700">
            Complete POS Sale
        </button>
    </div>
</form>

<script>
    const posStockMap = @json($stockMap);
    const posProducts = @json($posProducts);
    const posBranchSelect = document.getElementById('pos_branch_id');
    const posTbody = document.getElementById('pos-tbody');
    const addPosBtn = document.getElementById('add-pos-row');
    const grandTotalEl = document.getElementById('pos-grand-total');
    let posIndex = 1;

    function refreshPosRows() {
        const bId = posBranchSelect.value;
        let total = 0;

        posTbody.querySelectorAll('.pos-row').forEach((row) => {
            const prodSelect = row.querySelector('.pos-product');
            const pId = prodSelect.value;
            const availCell = row.querySelector('.pos-avail');
            const qtyInput = row.querySelector('.pos-qty');
            const priceInput = row.querySelector('.pos-price');
            const lineCell = row.querySelector('.pos-line-total');

            if (bId && pId) {
                const key = `${bId}_${pId}`;
                const avail = Object.prototype.hasOwnProperty.call(posStockMap, key) ? Number(posStockMap[key]) : 0;
                availCell.textContent = avail.toFixed(2);
            } else {
                availCell.textContent = '-';
            }

            const qty = Math.max(0, parseFloat(qtyInput.value || 0));
            const price = Math.max(0, parseFloat(priceInput.value || 0));
            const lineTotal = qty * price;
            total += lineTotal;
            lineCell.textContent = lineTotal.toFixed(2);
        });

        grandTotalEl.textContent = total.toFixed(2);
    }

    addPosBtn.addEventListener('click', () => {
        const idx = posIndex++;
        const opts = posProducts.map(p => `<option value="${p.id}" data-price="${p.price}">${p.name}</option>`).join('');
        const tr = document.createElement('tr');
        tr.className = 'pos-row';
        tr.innerHTML = `
            <td class="py-2.5 px-4">
                <select name="items[${idx}][product_id]" required class="pos-product w-full rounded border-slate-300 border px-2.5 py-1.5 text-sm">
                    <option value="">-- Select Product --</option>${opts}
                </select>
            </td>
            <td class="py-2.5 px-4 text-right font-mono pos-avail text-slate-600">-</td>
            <td class="py-2.5 px-4">
                <input type="number" step="0.01" min="0" name="items[${idx}][quantity]" value="1" required
                       class="pos-qty w-full text-right rounded border-slate-300 border px-2.5 py-1.5 font-mono text-sm">
            </td>
            <td class="py-2.5 px-4">
                <input type="number" step="0.01" min="0" name="items[${idx}][unit_price]" value="0"
                       class="pos-price w-full text-right rounded border-slate-300 border px-2.5 py-1.5 font-mono text-sm">
            </td>
            <td class="py-2.5 px-4 text-right font-mono pos-line-total">0.00</td>
            <td class="py-2.5 px-4 text-center">
                <button type="button" class="pos-remove text-rose-600 hover:text-rose-800 text-xs font-medium">Remove</button>
            </td>
        `;
        posTbody.appendChild(tr);
        refreshPosRows();
    });

    posTbody.addEventListener('change', (e) => {
        if (e.target.classList.contains('pos-product')) {
            const opt = e.target.selectedOptions[0];
            const row = e.target.closest('.pos-row');
            const priceInput = row.querySelector('.pos-price');
            if (opt && opt.dataset.price !== undefined) {
                priceInput.value = Number(opt.dataset.price).toFixed(2);
            }
        }
        refreshPosRows();
    });

    posTbody.addEventListener('input', refreshPosRows);
    posBranchSelect.addEventListener('change', refreshPosRows);
    posTbody.addEventListener('click', (e) => {
        if (e.target.classList.contains('pos-remove') && posTbody.querySelectorAll('.pos-row').length > 1) {
            e.target.closest('.pos-row').remove();
            refreshPosRows();
        }
    });

    refreshPosRows();
</script>
@endsection