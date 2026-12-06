<?php

namespace App\Services;

use App\Models\BranchStock;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentService
{
    /**
     * Adjust branch stock atomically (`in` -> `adjustment_in`, `out` -> `adjustment_out`).
     *
     * @param  array{
     *     branch_id: int|string,
     *     product_id: int|string,
     *     direction: 'in'|'out',
     *     quantity: int|float|string,
     *     reason?: string|null
     * }  $data
     */
    public function adjust(array $data, ?int $userId = null): StockMovement
    {
        return DB::transaction(function () use ($data, $userId): StockMovement {
            $branchId = (int) $data['branch_id'];
            $productId = (int) $data['product_id'];
            $direction = $data['direction'];
            $qty = round((float) $data['quantity'], 2);

            if (! in_array($direction, ['in', 'out'], true)) {
                throw ValidationException::withMessages([
                    'direction' => ['Adjustment direction must be either "in" or "out".'],
                ]);
            }

            if ($qty <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => ['Adjustment quantity must be greater than zero.'],
                ]);
            }

            $stock = BranchStock::where('branch_id', $branchId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            $currentQty = (float) ($stock->quantity ?? 0);

            if ($direction === 'out') {
                if ($currentQty + 0.0001 < $qty) {
                    throw ValidationException::withMessages([
                        'quantity' => ["Cannot adjust out {$qty}. Available stock: {$currentQty}."],
                    ]);
                }

                $newQty = round($currentQty - $qty, 2);
                $stock->update(['quantity' => $newQty]);
                $type = 'adjustment_out';
                $change = -$qty;
            } else {
                $newQty = round($currentQty + $qty, 2);

                if ($stock) {
                    $stock->update(['quantity' => $newQty]);
                } else {
                    BranchStock::create([
                        'branch_id' => $branchId,
                        'product_id' => $productId,
                        'quantity' => $newQty,
                    ]);
                }

                $type = 'adjustment_in';
                $change = $qty;
            }

            $product = Product::find($productId);

            return StockMovement::create([
                'branch_id' => $branchId,
                'product_id' => $productId,
                'type' => $type,
                'reference_type' => 'stock_adjustment',
                'reference_id' => null,
                'quantity_change' => $change,
                'unit_cost' => $product?->unit_cost !== null ? (float) $product->unit_cost : null,
                'created_by' => $userId,
            ]);
        });
    }
}