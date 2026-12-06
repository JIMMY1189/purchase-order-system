@extends('layouts.app')

@section('content')
<h1 class="text-2xl font-bold mb-6">Receive Goods (GRN)</h1>

<form method="GET" action="{{ route('goods-receipts.create') }}" class="bg-white p-4 rounded-xl border border-slate-200 mb-6 flex flex-wrap items-end gap-4">
    <div class="flex-1 min-w-[240px]">
        <label class="block text-xs font-medium text-slate-600 mb-1">Select Approved / Partially Received PO</label>
        <select name="purchase_order_id" onchange="this.form.submit()" class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
            <option value="">-- Choose Purchase Order --</option>
            @foreach ($eligibleOrders as $order)
                <option value="{{ $order->id }}" @selected(optional($selectedPo)->id === $order->id)>
                    {{ $order->po_number }} ({{ $order->status }}) — {{ $order->branch->name ?? '' }}
                </option>
            @endforeach
        </select>
    </div>
</form>

@if ($selectedPo)
    <form method="POST" action="{{ route('goods-receipts.store') }}" class="bg-white p-6 rounded-xl border border-slate-200 space-y-6">
        @csrf
        <input type="hidden" name="purchase_order_id" value="{{ $selectedPo->id }}">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">GRN Number</label>
                <input type="text" name="grn_number" value="{{ old('grn_number', 'GRN-' . now()->format('Ymd-His')) }}" required
                       class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Received Date</label>
                <input type="datetime-local" name="received_at" value="{{ old('received_at', now()->format('Y-m-d\TH:i')) }}"
                       class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Notes</label>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Optional remarks"
                       class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-lg">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="py-2.5 px-4">Product</th>
                        <th class="py-2.5 px-4 text-right">Ordered</th>
                        <th class="py-2.5 px-4 text-right">Already Received</th>
                        <th class="py-2.5 px-4 text-right">Remaining</th>
                        <th class="py-2.5 px-4 text-right w-44">Receive Now</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($selectedPo->items as $index => $item)
                        @php
                            $remaining = max(0, (float) $item->quantity_ordered - (float) $item->quantity_received);
                        @endphp
                        <tr>
                            <td class="py-2.5 px-4 font-medium">{{ $item->product->name ?? ('Product #' . $item->product_id) }}</td>
                            <td class="py-2.5 px-4 text-right font-mono">{{ number_format((float) $item->quantity_ordered, 2) }}</td>
                            <td class="py-2.5 px-4 text-right font-mono">{{ number_format((float) $item->quantity_received, 2) }}</td>
                            <td class="py-2.5 px-4 text-right font-mono text-emerald-700 font-semibold">{{ number_format($remaining, 2) }}</td>
                            <td class="py-2.5 px-4 text-right">
                                <input type="hidden" name="items[{{ $index }}][purchase_order_item_id]" value="{{ $item->id }}">
                                <input type="number" step="0.01" min="0" max="{{ $remaining }}"
                                       name="items[{{ $index }}][quantity_received_now]"
                                       value="{{ old("items.$index.quantity_received_now", 0) }}"
                                       @disabled($remaining <= 0)
                                       class="w-full text-right rounded border-slate-300 border px-2.5 py-1.5 font-mono text-sm disabled:bg-slate-100">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-emerald-600 text-white px-5 py-2.5 text-sm font-medium hover:bg-emerald-700">
                Confirm &amp; Post GRN
            </button>
        </div>
    </form>
@endif
@endsection
EOF