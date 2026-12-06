<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Inventory & PO System' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen flex flex-col">
    @php
        $isPoActive = request()->routeIs('purchase-orders.*');
        $isGrnActive = request()->routeIs('goods-receipts.*');
        $isLedgerActive = request()->routeIs('stock-movements.*');
        $isTransferActive = request()->routeIs('stock-transfers.*');
        $isBranchStockActive = request()->routeIs('branch-stocks.*');
        $isPosActive = request()->routeIs('pos.*');
        $isAdjustmentActive = request()->routeIs('stock-adjustments.*');
    @endphp

    <nav class="bg-slate-900 text-white border-b border-slate-800 sticky top-0 z-30 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('purchase-orders.index') }}" class="flex items-center gap-2.5 font-semibold text-base tracking-tight">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-sm font-bold">
                    PO
                </span>
                <span>Inventory &amp; PO</span>
            </a>

            <div class="flex flex-wrap items-center gap-1.5 text-xs sm:text-sm font-medium">
                <a href="{{ route('purchase-orders.index') }}"
                   @class([
                       'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg transition',
                       'bg-sky-500 text-slate-950 font-semibold shadow-sm' => $isPoActive,
                       'text-slate-300 hover:bg-slate-800 hover:text-white' => ! $isPoActive,
                   ])>
                    <span @class(['h-2 w-2 rounded-full', 'bg-slate-950' => $isPoActive, 'bg-sky-400' => ! $isPoActive])></span>
                    <span>Purchase Orders</span>
                </a>

                <a href="{{ route('goods-receipts.index') }}"
                   @class([
                       'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg transition',
                       'bg-emerald-500 text-slate-950 font-semibold shadow-sm' => $isGrnActive,
                       'text-slate-300 hover:bg-slate-800 hover:text-white' => ! $isGrnActive,
                   ])>
                    <span @class(['h-2 w-2 rounded-full', 'bg-slate-950' => $isGrnActive, 'bg-emerald-400' => ! $isGrnActive])></span>
                    <span>GRN</span>
                </a>

                <a href="{{ route('stock-movements.index') }}"
                   @class([
                       'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg transition',
                       'bg-amber-400 text-slate-950 font-semibold shadow-sm' => $isLedgerActive,
                       'text-slate-300 hover:bg-slate-800 hover:text-white' => ! $isLedgerActive,
                   ])>
                    <span @class(['h-2 w-2 rounded-full', 'bg-slate-950' => $isLedgerActive, 'bg-amber-400' => ! $isLedgerActive])></span>
                    <span>Stock Ledger</span>
                </a>

                <a href="{{ route('stock-transfers.create') }}"
                   @class([
                       'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg transition',
                       'bg-violet-400 text-slate-950 font-semibold shadow-sm' => $isTransferActive,
                       'text-slate-300 hover:bg-slate-800 hover:text-white' => ! $isTransferActive,
                   ])>
                    <span @class(['h-2 w-2 rounded-full', 'bg-slate-950' => $isTransferActive, 'bg-violet-400' => ! $isTransferActive])></span>
                    <span>Transfer</span>
                </a>

                <a href="{{ route('branch-stocks.index') }}"
                   @class([
                       'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg transition',
                       'bg-cyan-400 text-slate-950 font-semibold shadow-sm' => $isBranchStockActive,
                       'text-slate-300 hover:bg-slate-800 hover:text-white' => ! $isBranchStockActive,
                   ])>
                    <span @class(['h-2 w-2 rounded-full', 'bg-slate-950' => $isBranchStockActive, 'bg-cyan-400' => ! $isBranchStockActive])></span>
                    <span>Branch Stocks</span>
                </a>

                <a href="{{ route('pos.create') }}"
                   @class([
                       'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg transition',
                       'bg-lime-400 text-slate-950 font-semibold shadow-sm' => $isPosActive,
                       'text-slate-300 hover:bg-slate-800 hover:text-white' => ! $isPosActive,
                   ])>
                    <span @class(['h-2 w-2 rounded-full', 'bg-slate-950' => $isPosActive, 'bg-lime-400' => ! $isPosActive])></span>
                    <span>POS Sale</span>
                </a>

                <a href="{{ route('stock-adjustments.create') }}"
                   @class([
                       'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg transition',
                       'bg-rose-400 text-slate-950 font-semibold shadow-sm' => $isAdjustmentActive,
                       'text-slate-300 hover:bg-slate-800 hover:text-white' => ! $isAdjustmentActive,
                   ])>
                    <span @class(['h-2 w-2 rounded-full', 'bg-slate-950' => $isAdjustmentActive, 'bg-rose-400' => ! $isAdjustmentActive])></span>
                    <span>Adjustment</span>
                </a>
            </div>
        </div>
    </nav>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 py-6">
        @if (session('success'))
            <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-900 flex items-center justify-between">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-900">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-3 text-center text-xs text-slate-500">
        Laravel 12 · Multi-Branch Purchase Order, GRN, POS &amp; Stock Ledger System
    </footer>
</body>
</html>