<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Product;
use App\Services\StockAdjustmentService;
use Illuminate\Http\Request;

class StockAdjustmentController extends Controller
{
    public function __construct(
        private readonly StockAdjustmentService $adjustmentService
    ) {}

    public function create()
    {
        $branches = Branch::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        $stockMap = BranchStock::query()
            ->get()
            ->mapWithKeys(fn (BranchStock $s) => ["{$s->branch_id}_{$s->product_id}" => (float) $s->quantity]);

        return view('stock-adjustments.create', compact('branches', 'products', 'stockMap'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'direction' => ['required', 'in:in,out'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $movement = $this->adjustmentService->adjust(
            data: $validated,
            userId: $request->user()?->id
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Stock adjustment recorded successfully.',
                'data' => $movement,
            ], 201);
        }

        return redirect()
            ->route('stock-movements.index')
            ->with('success', "Stock adjustment ({$movement->type}) recorded in the ledger.");
    }
}