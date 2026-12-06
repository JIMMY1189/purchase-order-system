<?php

namespace App\Services;

use App\Models\BranchStock;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderReceivingService
{
    /**
     * Record a Goods Receipt Note (GRN) against an approved/partially-received PO.
     *
     * @param  array{
     *     grn_number: string,
     *     purchase_order_id: int|string,
     *     received_at?: string|\DateTimeInterface|null,
     *     notes?: string|null,
     *     items: array<int, array{
     *         purchase_order_item_id: int|string,
     *         quantity_received_now: int|float|string
     *     }>
     * }  $data
     */
    public function receive(array $data, ?int $userId = null): GoodsReceipt
    {
        return DB::transaction(function () use ($data, $userId): GoodsReceipt {
            // 1. Lock the Purchase Order row to serialize concurrent GRN requests
            /** @var PurchaseOrder $po */
            $po = PurchaseOrder::lockForUpdate()->findOrFail($data['purchase_order_id']);

            if (! in_array($po->status, ['approved', 'partially_received'], true)) {
                throw ValidationException::withMessages([
                    'purchase_order_id' => [
                        "Goods can only be received for approved or partially received POs. Current status: '{$po->status}'.",
                    ],
                ]);
            }

            // 2. Create Goods Receipt header
            $grn = GoodsReceipt::create([
                'grn_number' => $data['grn_number'],
                'purchase_order_id' => $po->id,
                'received_by' => $userId,
                'received_at' => $data['received_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $line) {
                $qtyNow = (float) $line['quantity_received_now'];

                if ($qtyNow <= 0) {
                    throw ValidationException::withMessages([
                        'items' => ['Quantity received now must be greater than zero.'],
                    ]);
                }

                // 3. Lock the PO item row to prevent race conditions & over-receiving
                /** @var PurchaseOrderItem $poItem */
                $poItem = PurchaseOrderItem::where('purchase_order_id', $po->id)
                    ->lockForUpdate()
                    ->findOrFail($line['purchase_order_item_id']);

                $remainingQty = (float) $poItem->quantity_ordered - (float) $poItem->quantity_received;

                if ($qtyNow > $remainingQty + 0.0001) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Item #{$poItem->id} exceeds remaining quantity ({$remainingQty}). Tried to receive: {$qtyNow}.",
                        ],
                    ]);
                }

                // 4. Create GRN line item
                $grn->items()->create([
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received_now' => $qtyNow,
                ]);

                // 5. Update PO item received quantity
                $poItem->update([
                    'quantity_received' => round((float) $poItem->quantity_received + $qtyNow, 2),
                ]);

                // 6. Lock or create BranchStock and increment quantity
                /** @var BranchStock $stock */
                $stock = BranchStock::where('branch_id', $po->branch_id)
                    ->where('product_id', $poItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $stock) {
                    $stock = BranchStock::create([
                        'branch_id' => $po->branch_id,
                        'product_id' => $poItem->product_id,
                        'quantity' => 0,
                    ]);

                    $stock = BranchStock::where('id', $stock->id)
                        ->lockForUpdate()
                        ->firstOrFail();
                }

                $stock->update([
                    'quantity' => round((float) $stock->quantity + $qtyNow, 2),
                ]);

                // 7. Append immutable StockMovement ledger entry
                StockMovement::create([
                    'branch_id' => $po->branch_id,
                    'product_id' => $poItem->product_id,
                    'type' => 'grn_in',
                    'reference_type' => GoodsReceipt::class,
                    'reference_id' => $grn->id,
                    'quantity_change' => $qtyNow,
                    'unit_cost' => $poItem->unit_cost,
                    'created_by' => $userId,
                ]);
            }

            // 8. Re-evaluate overall PO receiving status
            $allItems = PurchaseOrderItem::where('purchase_order_id', $po->id)->get();

            $isFullyReceived = $allItems->every(
                fn (PurchaseOrderItem $item): bool => (float) $item->quantity_received >= (float) $item->quantity_ordered - 0.0001
            );

            $po->update([
                'status' => $isFullyReceived ? 'received' : 'partially_received',
            ]);

            return $grn->load([
                'purchaseOrder.branch',
                'purchaseOrder.supplier',
                'items.purchaseOrderItem.product',
            ]);
        });
    }
}