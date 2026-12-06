@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Create Purchase Order</h1>
    <a href="{{ route('purchase-orders.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">
        Back to PO List
    </a>
</div>

<form method="POST" action="{{ route('purchase-orders.store') }}" class="bg-white p-6 rounded-xl border border-slate-200 space-y-6">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
            <label for="po_number" class="block text-xs font-medium text-slate-600 mb-1">PO Number</label>
            <input id="po_number" type="text" name="po_number"
                   value="{{ old('po_number', 'PO-' . now()->format('Ymd-His')) }}" required
                   class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm font-mono">
        </div>

        <div>
            <label for="branch_id" class="block text-xs font-medium text-slate-600 mb-1">Branch</label>
            <select id="branch_id" name="branch_id" required
                    class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                <option value="">-- Select Branch --</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="supplier_id" class="block text-xs font-medium text-slate-600 mb-1">Supplier</label>
            <select id="supplier_id" name="supplier_id" required
                    class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                <option value="">-- Select Supplier --</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>
                        {{ $supplier->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="order_date" class="block text-xs font-medium text-slate-600 mb-1">Order Date</label>
            <input id="order_date" type="date" name="order_date"
                   value="{{ old('order_date', now()->toDateString()) }}" required
                   class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label for="expected_date" class="block text-xs font-medium text-slate-600 mb-1">Expected Delivery Date</label>
            <input id="expected_date" type="date" name="expected_date"
                   value="{{ old('expected_date') }}"
                   class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
        </div>

        <div>
            <label for="tax" class="block text-xs font-medium text-slate-600 mb-1">Tax Amount</label>
            <input id="tax" type="number" step="0.01" min="0" name="tax"
                   value="{{ old('tax', 0) }}"
                   class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm font-mono">
        </div>

        <div>
            <label for="notes" class="block text-xs font-medium text-slate-600 mb-1">Notes</label>
            <input id="notes" type="text" name="notes" value="{{ old('notes') }}"
                   placeholder="Optional notes"
                   class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
        </div>
    </div>

    <div class="border border-slate-200 rounded-lg overflow-hidden">
        <div class="bg-slate-50 px-4 py-2.5 border-b border-slate-200 flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">Order Items</span>
            <button type="button" id="add-item-btn"
                    class="rounded bg-slate-900 text-white px-3 py-1 text-xs font-medium hover:bg-slate-800">
                + Add Item
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left" id="items-table">
                <thead class="bg-slate-50/60 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="py-2.5 px-4">Product</th>
                        <th class="py-2.5 px-4 text-right w-36">Qty Ordered</th>
                        <th class="py-2.5 px-4 text-right w-40">Unit Cost</th>
                        <th class="py-2.5 px-4 text-right w-40">Line Total</th>
                        <th class="py-2.5 px-4 text-center w-20">Remove</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="items-tbody">
                    @php
                        $oldItems = old('items', [
                            ['product_id' => '', 'quantity_ordered' => 1, 'unit_cost' => 0],
                        ]);
                    @endphp

                    @foreach ($oldItems as $i => $row)
                        <tr class="item-row">
                            <td class="py-2.5 px-4">
                                <select name="items[{{ $i }}][product_id]" required
                                        class="w-full rounded border-slate-300 border px-2.5 py-1.5 text-sm">
                                    <option value="">-- Select Product --</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected(($row['product_id'] ?? '') == $product->id)>
                                            {{ $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2.5 px-4">
                                <input type="number" step="0.01" min="0.01"
                                       name="items[{{ $i }}][quantity_ordered]"
                                       value="{{ $row['quantity_ordered'] ?? 1 }}" required
                                       class="qty-input w-full text-right rounded border-slate-300 border px-2.5 py-1.5 font-mono text-sm">
                            </td>
                            <td class="py-2.5 px-4">
                                <input type="number" step="0.01" min="0"
                                       name="items[{{ $i }}][unit_cost]"
                                       value="{{ $row['unit_cost'] ?? 0 }}" required
                                       class="cost-input w-full text-right rounded border-slate-300 border px-2.5 py-1.5 font-mono text-sm">
                            </td>
                            <td class="py-2.5 px-4 text-right font-mono line-total">0.00</td>
                            <td class="py-2.5 px-4 text-center">
                                <button type="button" class="remove-item-btn text-rose-600 hover:text-rose-800 text-xs font-medium">
                                    Remove
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-2">
        <div class="text-sm text-slate-600 space-x-6 font-mono">
            <span>Subtotal: <strong id="subtotal-display" class="text-slate-900">0.00</strong></span>
            <span>Total: <strong id="total-display" class="text-emerald-700">0.00</strong></span>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('purchase-orders.index') }}"
               class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit"
                    class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800">
                Save Purchase Order
            </button>
        </div>
    </div>
</form>

<script>
    const productsData = @json($products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name]));
    const tbody = document.getElementById('items-tbody');
    const addBtn = document.getElementById('add-item-btn');
    const taxInput = document.getElementById('tax');
    const subtotalEl = document.getElementById('subtotal-display');
    const totalEl = document.getElementById('total-display');

    let nextIndex = tbody.querySelectorAll('.item-row').length;

    function buildProductOptions(selectedId = '') {
        let html = '<option value="">-- Select Product --</option>';
        for (const p of productsData) {
            const sel = String(p.id) === String(selectedId) ? ' selected' : '';
            html += `<option value="${p.id}"${sel}>${p.name}</option>`;
        }
        return html;
    }

    function recalculateTotals() {
        let subtotal = 0;
        tbody.querySelectorAll('.item-row').forEach((row) => {
            const qty = parseFloat(row.querySelector('.qty-input')?.value || 0);
            const cost = parseFloat(row.querySelector('.cost-input')?.value || 0);
            const lineTotal = Math.max(0, qty) * Math.max(0, cost);
            subtotal += lineTotal;
            const cell = row.querySelector('.line-total');
            if (cell) {
                cell.textContent = lineTotal.toFixed(2);
            }
        });

        const tax = Math.max(0, parseFloat(taxInput?.value || 0));
        const total = subtotal + tax;

        subtotalEl.textContent = subtotal.toFixed(2);
        totalEl.textContent = total.toFixed(2);
    }

    addBtn.addEventListener('click', () => {
        const idx = nextIndex++;
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.innerHTML = `
            <td class="py-2.5 px-4">
                <select name="items[${idx}][product_id]" required
                        class="w-full rounded border-slate-300 border px-2.5 py-1.5 text-sm">
                    ${buildProductOptions()}
                </select>
            </td>
            <td class="py-2.5 px-4">
                <input type="number" step="0.01" min="0.01"
                       name="items[${idx}][quantity_ordered]" value="1" required
                       class="qty-input w-full text-right rounded border-slate-300 border px-2.5 py-1.5 font-mono text-sm">
            </td>
            <td class="py-2.5 px-4">
                <input type="number" step="0.01" min="0"
                       name="items[${idx}][unit_cost]" value="0" required
                       class="cost-input w-full text-right rounded border-slate-300 border px-2.5 py-1.5 font-mono text-sm">
            </td>
            <td class="py-2.5 px-4 text-right font-mono line-total">0.00</td>
            <td class="py-2.5 px-4 text-center">
                <button type="button" class="remove-item-btn text-rose-600 hover:text-rose-800 text-xs font-medium">
                    Remove
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        recalculateTotals();
    });

    tbody.addEventListener('click', (e) => {
        if (e.target.classList.contains('remove-item-btn')) {
            const rows = tbody.querySelectorAll('.item-row');
            if (rows.length > 1) {
                e.target.closest('.item-row').remove();
                recalculateTotals();
            }
        }
    });

    tbody.addEventListener('input', (e) => {
        if (e.target.classList.contains('qty-input') || e.target.classList.contains('cost-input')) {
            recalculateTotals();
        }
    });

    taxInput.addEventListener('input', recalculateTotals);
    recalculateTotals();
</script>
@endsection