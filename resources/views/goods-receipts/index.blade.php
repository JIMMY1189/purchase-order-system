@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Goods Receipts (GRNs)</h1>
    <a href="{{ route('goods-receipts.create') }}"
       class="rounded-lg bg-emerald-600 text-white px-4 py-2 text-sm font-medium hover:bg-emerald-700">
        + Receive Goods
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
            <tr>
                <th class="py-3 px-4">GRN #</th>
                <th class="py-3 px-4">PO #</th>
                <th class="py-3 px-4">Branch</th>
                <th class="py-3 px-4">Received At</th>
                <th class="py-3 px-4">Received Items</th>
                <th class="py-3 px-4">Notes</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($goodsReceipts as $grn)
                <tr>
                    <td class="py-3 px-4 font-mono font-medium">{{ $grn->grn_number }}</td>
                    <td class="py-3 px-4 font-mono">{{ $grn->purchaseOrder->po_number ?? ('PO #' . $grn->purchase_order_id) }}</td>
                    <td class="py-3 px-4">{{ $grn->purchaseOrder->branch->name ?? '-' }}</td>
                    <td class="py-3 px-4">{{ $grn->received_at }}</td>
                    <td class="py-3 px-4">
                        <ul class="space-y-0.5 text-xs">
                            @foreach ($grn->items as $grnItem)
                                @php
                                    $productName = $grnItem->purchaseOrderItem->product->name
                                        ?? ('Item #' . $grnItem->purchase_order_item_id);
                                @endphp
                                <li>
                                    <span class="font-medium">{{ $productName }}</span>:
                                    <span class="font-mono text-emerald-700">+{{ number_format((float) $grnItem->quantity_received_now, 2) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </td>
                    <td class="py-3 px-4 text-slate-600">{{ $grn->notes ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-6 px-4 text-center text-slate-500">No goods receipts recorded yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection