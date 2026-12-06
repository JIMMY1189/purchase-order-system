<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\PosSale;
use App\Services\PosSaleService;
use Illuminate\Http\Request;

class PosSaleController extends Controller
{
    public function __construct(
        private readonly PosSaleService $posSaleService
    ) {}

    public function create()
    {
        $branches = Branch::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        // Branch + Product အလိုက် လက်ကျန် stock map ဖန်တီးခြင်း
        $stockMap = BranchStock::all()
            ->groupBy('branch_id')
            ->map(fn ($rows) => $rows->pluck('quantity', 'product_id'));

        $posProducts = $products->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku ?? null,
            'price' => (float) ($p->price ?? $p->unit_cost ?? 0),
        ])->values();

        return view('pos.create', compact('branches', 'products', 'stockMap', 'posProducts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $activeItems = array_values(array_filter(
            $validated['items'],
            fn (array $row): bool => (float) $row['quantity'] > 0
        ));

        if (count($activeItems) === 0) {
            return back()
                ->withInput()
                ->withErrors(['items' => 'Please enter a sale quantity greater than zero for at least one item.']);
        }

        $validated['items'] = $activeItems;

        $result = $this->posSaleService->checkout(
            data: $validated,
            userId: $request->user()?->id
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'POS sale recorded successfully.',
                'data' => $result,
            ], 201);
        }

        return redirect()
            ->route('stock-movements.index', ['type' => 'pos_sale'])
            ->with('success', "POS sale {$result['invoice_number']} completed (Subtotal: " . number_format($result['subtotal'], 2) . ").");
    }

    public function receipt(int $sale)
{
    $posSale = PosSale::with(['branch', 'items.product'])->findOrFail($sale);

    return view('pos.receipt', compact('posSale'));
}
}