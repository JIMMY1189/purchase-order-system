<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Product;
use Illuminate\Http\Request;

class BranchStockController extends Controller
{
    public function index(Request $request)
    {
        $query = BranchStock::with(['branch', 'product'])
            ->orderBy('branch_id')
            ->orderBy('product_id');

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->integer('branch_id'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->string('search'));
            $query->whereHas('product', function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%");
            });
        }

        $stocks = $query->get();
        $branches = Branch::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $stocks]);
        }

        return view('branch-stocks.index', compact('stocks', 'branches', 'products'));
    }
}