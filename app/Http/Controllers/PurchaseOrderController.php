<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $purchaseOrders = PurchaseOrder::with(['branch', 'supplier', 'items.product'])
            ->latest('id')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $purchaseOrders]);
        }

        return view('purchase-orders.index', compact('purchaseOrders'));
    }

    public function create()
    {
        $branches = Branch::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        return view('purchase-orders.create', compact('branches', 'suppliers', 'products'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'po_number' => ['required', 'string', 'max:100', 'unique:purchase_orders,po_number'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'order_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity_ordered' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $po = DB::transaction(function () use ($validated, $request): PurchaseOrder {
            $subtotal = 0;

            foreach ($validated['items'] as $item) {
                $subtotal += (float) $item['quantity_ordered'] * (float) $item['unit_cost'];
            }

            $subtotal = round($subtotal, 2);
            $tax = round((float) ($validated['tax'] ?? 0), 2);
            $totalAmount = round($subtotal + $tax, 2);

            $po = PurchaseOrder::create([
                'po_number' => $validated['po_number'],
                'branch_id' => $validated['branch_id'],
                'supplier_id' => $validated['supplier_id'],
                'order_date' => $validated['order_date'],
                'expected_date' => $validated['expected_date'] ?? null,
                'status' => 'draft',
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total_amount' => $totalAmount,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($validated['items'] as $item) {
                $qty = (float) $item['quantity_ordered'];
                $cost = (float) $item['unit_cost'];

                $po->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity_ordered' => $qty,
                    'quantity_received' => 0,
                    'unit_cost' => $cost,
                    'line_total' => round($qty * $cost, 2),
                ]);
            }

            return $po->load(['branch', 'supplier', 'items.product']);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Purchase order created.',
                'data' => $po,
            ], 201);
        }

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', "Purchase order {$po->po_number} created.");
    }

    public function approve(Request $request, PurchaseOrder $purchaseOrder)
    {
        DB::transaction(function () use ($purchaseOrder): void {
            /** @var PurchaseOrder $lockedPo */
            $lockedPo = PurchaseOrder::lockForUpdate()->findOrFail($purchaseOrder->id);

            if (! in_array($lockedPo->status, ['draft', 'pending'], true)) {
                abort(422, "Cannot approve PO in status '{$lockedPo->status}'.");
            }

            $lockedPo->update(['status' => 'approved']);
        });

        $purchaseOrder->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Purchase order approved.',
                'data' => $purchaseOrder,
            ]);
        }

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', "Purchase order {$purchaseOrder->po_number} approved.");
    }
}