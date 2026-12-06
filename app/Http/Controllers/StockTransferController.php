<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Product;
use App\Services\StockTransferService;
use Illuminate\Http\Request;

class StockTransferController extends Controller
{
    public function __construct(
        private readonly StockTransferService $transferService
    ) {}

    public function create(Request $request)
    {
        $branches = Branch::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        $stockMap = BranchStock::query()
            ->get()
            ->mapWithKeys(fn (BranchStock $s) => ["{$s->branch_id}_{$s->product_id}" => (float) $s->quantity]);

        return view('stock-transfers.create', compact('branches', 'products', 'stockMap'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'from_branch_id' => ['required', 'integer', 'exists:branches,id', 'different:to_branch_id'],
            'to_branch_id' => ['required', 'integer', 'exists:branches,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = $this->transferService->transfer(
            data: $validated,
            userId: $request->user()?->id
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Stock transferred successfully.',
                'data' => $result,
            ], 201);
        }

        return redirect()
            ->route('stock-movements.index')
            ->with('success', 'Stock transfer completed and recorded in the ledger.');
    }
}