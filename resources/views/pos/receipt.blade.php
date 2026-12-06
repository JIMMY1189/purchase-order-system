@extends('layouts.app')

@section('content')
<style>
    @media print {
        body * {
            visibility: hidden;
        }
        #printable-receipt, #printable-receipt * {
            visibility: visible;
        }
        #printable-receipt {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            box-shadow: none !important;
            border: none !important;
        }
        .no-print {
            display: none !important;
        }
    }
</style>

<div class="max-w-2xl mx-auto px-4 py-6 space-y-4">
    {{-- Action Bar (Print မှာ မပေါ်ပါ) --}}
    <div class="no-print flex items-center justify-between gap-2">
        <a href="{{ route('pos.create') }}"
           class="px-3.5 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">
            ← New POS Sale
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('stock-movements.index', ['type' => 'pos_sale']) }}"
               class="px-3.5 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">
                Stock Ledger
            </a>
            <button type="button" onclick="window.print()"
                    class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">
                Print Receipt
            </button>
        </div>
    </div>

    {{-- Printable Receipt Card --}}
    <div id="printable-receipt" class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-6">
        <div class="flex items-start justify-between border-b border-slate-200 pb-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900">POS SALES RECEIPT</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Branch: <span class="font-semibold text-slate-700">{{ $posSale->branch->name ?? '-' }}</span>
                </p>
            </div>
            <div class="text-right text-xs text-slate-600 space-y-0.5">
                <p><span class="font-semibold text-slate-800">Invoice:</span> {{ $posSale->invoice_number ?? ('#' . $posSale->id) }}</p>
                <p><span class="font-semibold text-slate-800">Date:</span> {{ $posSale->created_at?->format('Y-m-d H:i') }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="py-2 text-left font-medium">Item</th>
                        <th class="py-2 text-right font-medium">Qty</th>
                        <th class="py-2 text-right font-medium">Price</th>
                        <th class="py-2 text-right font-medium">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($posSale->items ?? [] as $line)
                        @php
                            $qty = (float) ($line->quantity ?? 0);
                            $price = (float) ($line->unit_price ?? 0);
                            $lineTotal = (float) ($line->line_total ?? ($qty * $price));
                        @endphp
                        <tr>
                            <td class="py-2.5 text-slate-800 font-medium">
                                {{ $line->product->name ?? ('Product #' . $line->product_id) }}
                            </td>
                            <td class="py-2.5 text-right text-slate-700">{{ $qty }}</td>
                            <td class="py-2.5 text-right text-slate-700">{{ number_format($price, 2) }}</td>
                            <td class="py-2.5 text-right font-semibold text-slate-900">{{ number_format($lineTotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 pt-4 flex items-center justify-between">
            <div class="text-xs text-slate-500 max-w-xs">
                @if (!empty($posSale->notes))
                    <p><span class="font-semibold text-slate-700">Notes:</span> {{ $posSale->notes }}</p>
                @else
                    <p>Thank you for your purchase.</p>
                @endif
            </div>
            <div class="text-right">
                <span class="text-xs uppercase tracking-wide text-slate-500 block">Grand Total</span>
                <span class="text-2xl font-bold text-slate-900">
                    {{ number_format((float) ($posSale->subtotal ?? $posSale->total_amount ?? 0), 2) }}
                </span>
            </div>
        </div>
    </div>
</div>
@endsection