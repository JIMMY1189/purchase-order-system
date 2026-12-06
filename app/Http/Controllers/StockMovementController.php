<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $baseQuery = StockMovement::query();

        if ($request->filled('branch_id')) {
            $baseQuery->where('branch_id', $request->integer('branch_id'));
        }

        if ($request->filled('product_id')) {
            $baseQuery->where('product_id', $request->integer('product_id'));
        }

        if ($request->filled('from_date')) {
            $baseQuery->whereDate('created_at', '>=', $request->date('from_date'));
        }

        if ($request->filled('to_date')) {
            $baseQuery->whereDate('created_at', '<=', $request->date('to_date'));
        }

        $type = $request->string('type')->toString();

        // Summary cards တွက်ချက်ခြင်း
        $summaryQuery = clone $baseQuery;
        $totalMovements = (clone $summaryQuery)->when($type !== '', fn ($q) => $q->where('type', $type))->count();

        $inTypes = ['grn_in', 'transfer_in', 'adjustment_in'];
        $outTypes = ['transfer_out', 'pos_sale', 'adjustment_out'];

        $inflowCount = (clone $summaryQuery)->whereIn('type', $inTypes)->count();
        $outflowCount = (clone $summaryQuery)->whereIn('type', $outTypes)->count();
        $posSaleCount = (clone $summaryQuery)->where('type', 'pos_sale')->count();

        // Table pagination အတွက် query
        $movementsQuery = (clone $baseQuery)->with(['branch', 'product'])->latest('id');
        if ($type !== '') {
            $movementsQuery->where('type', $type);
        }

        $movements = $movementsQuery->paginate(20)->withQueryString();
        $branches = Branch::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        $movementTypes = [
            'grn_in' => 'GRN In',
            'transfer_out' => 'Transfer Out',
            'transfer_in' => 'Transfer In',
            'pos_sale' => 'POS Sale',
            'adjustment_in' => 'Adjustment In',
            'adjustment_out' => 'Adjustment Out',
        ];

        $quickChips = [
            '' => 'All Movements',
            'grn_in' => 'GRN In',
            'transfer_out' => 'Transfer Out',
            'transfer_in' => 'Transfer In',
            'pos_sale' => 'POS Sale',
            'adjustment_in' => 'Adjustment In',
            'adjustment_out' => 'Adjustment Out',
        ];

        return view('stock-movements.index', compact(
            'movements',
            'branches',
            'products',
            'movementTypes',
            'quickChips',
            'totalMovements',
            'inflowCount',
            'outflowCount',
            'posSaleCount',
            'type'
        ));
    }
}