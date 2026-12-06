@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Purchase Orders</h1>
    <a href="{{ route('purchase-orders.create') }}" class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800">
        + New Purchase Order
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
            <tr>
                <th class="py-3 px-4">PO #</th>
                <th class="py-3 px-4">Branch</th>
                <th class="py-3 px-4">Supplier</th>
                <th class="py-3 px-4">Order Date</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4 text-right">Total</th>
                <th class="py-3 px-4 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($purchaseOrders as $po)
                <tr>
                    <td class="py-3 px-4 font-medium">{{ $po->po_number }}</td>
                    <td class="py-3 px-4">{{ $po->branch->name ?? $po->branch_id }}</td>
                    <td class="py-3 px-4">{{ $po->supplier->name ?? $po->supplier_id }}</td>
                    <td class="py-3 px-4">{{ $po->order_date }}</td>
                    <td class="py-3 px-4">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium
                            @if($po->status === 'received') bg-emerald-100 text-emerald-800
                            @elseif($po->status === 'partially_received') bg-amber-100 text-amber-800
                            @elseif($po->status === 'approved') bg-sky-100 text-sky-800
                            @else bg-slate-100 text-slate-700 @endif">
                            {{ $po->status }}
                        </span>
                    </td>
                    <td class="py-3 px-4 text-right font-mono">{{ number_format((float) $po->total_amount, 2) }}</td>
                    <td class="py-3 px-4 text-right space-x-2">
                        @if ($po->status === 'draft' || $po->status === 'pending')
                            <form method="POST" action="{{ route('purchase-orders.approve', $po) }}" class="inline">
                                @csrf
                                <button type="submit" class="rounded bg-sky-600 text-white px-3 py-1 text-xs font-medium hover:bg-sky-700">
                                    Approve
                                </button>
                            </form>
                        @endif

                        @if (in_array($po->status, ['approved', 'partially_received'], true))
                            <a href="{{ route('goods-receipts.create', ['purchase_order_id' => $po->id]) }}"
                               class="inline-block rounded bg-emerald-600 text-white px-3 py-1 text-xs font-medium hover:bg-emerald-700">
                                Receive GRN
                            </a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-6 px-4 text-center text-slate-500">No purchase orders found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
