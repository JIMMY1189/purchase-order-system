<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderReceivingService;
use Illuminate\Http\Request;

class GoodsReceiptController extends Controller
{
    public function __construct(
        private readonly PurchaseOrderReceivingService $receivingService
    ) {}

    public function index(Request $request)
    {
        $goodsReceipts = GoodsReceipt::with([
            'purchaseOrder.branch',
            'purchaseOrder.supplier',
            'items.purchaseOrderItem.product',
        ])
            ->latest('id')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $goodsReceipts]);
        }

        return view('goods-receipts.index', compact('goodsReceipts'));
    }

    public function create(Request $request)
    {
        $eligibleOrders = PurchaseOrder::with(['branch', 'supplier', 'items.product'])
            ->whereIn('status', ['approved', 'partially_received'])
            ->latest('id')
            ->get();

        $selectedPo = null;
        if ($request->filled('purchase_order_id')) {
            $selectedPo = $eligibleOrders->firstWhere('id', $request->integer('purchase_order_id'));
        }

        return view('goods-receipts.create', compact('eligibleOrders', 'selectedPo'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'grn_number' => ['required', 'string', 'max:100', 'unique:goods_receipts,grn_number'],
            'purchase_order_id' => ['required', 'integer', 'exists:purchase_orders,id'],
            'received_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['required', 'integer', 'exists:purchase_order_items,id'],
            'items.*.quantity_received_now' => ['required', 'numeric', 'min:0'],
        ]);

        // Web form မှာ receive မလုပ်တဲ့ row တွေကို quantity_received_now = 0 နဲ့ ပို့နိုင်လို့ > 0 ရှိတဲ့ row တွေပဲ စစ်ထုတ်ပါတယ်
        $activeItems = array_values(array_filter(
            $validated['items'],
            fn (array $row): bool => (float) $row['quantity_received_now'] > 0
        ));

        if (count($activeItems) === 0) {
            return back()
                ->withInput()
                ->withErrors(['items' => 'Please enter a quantity greater than zero for at least one item.']);
        }

        $validated['items'] = $activeItems;

        $grn = $this->receivingService->receive(
            data: $validated,
            userId: $request->user()?->id
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Goods receipt recorded successfully.',
                'data' => $grn,
            ], 201);
        }

        return redirect()
            ->route('goods-receipts.index')
            ->with('success', "GRN {$grn->grn_number} posted successfully.");
    }
}