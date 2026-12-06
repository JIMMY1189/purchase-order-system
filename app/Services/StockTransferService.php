<?php

namespace App\Services;

use App\Models\BranchStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferService
{
    /**
     * Transfer stock atomically from one branch to another and record ledger entries.
     *
     * @param  array{
     *     from_branch_id: int|string,
     *     to_branch_id: int|string,
     *     product_id: int|string,
     *     quantity: int|float|string,
     *     notes?: string|null
     * }  $data
     */
    public function transfer(array $data, ?int $userId = null): array
    {
        return DB::transaction(function () use ($data, $userId): array {
            $fromBranchId = (int) $data['from_branch_id'];
            $toBranchId = (int) $data['to_branch_id'];
            $productId = (int) $data['product_id'];
            $qty = round((float) $data['quantity'], 2);

            if ($fromBranchId === $toBranchId) {
                throw ValidationException::withMessages([
                    'to_branch_id' => ['Source and destination branches must be different.'],
                ]);
            }

            if ($qty <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => ['Transfer quantity must be greater than zero.'],
                ]);
            }

            // Lock rows in deterministic branch order to avoid deadlocks
            $firstBranchId = min($fromBranchId, $toBranchId);
            $secondBranchId = max($fromBranchId, $toBranchId);

            BranchStock::where('branch_id', $firstBranchId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            BranchStock::where('branch_id', $secondBranchId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            $sourceStock = BranchStock::where('branch_id', $fromBranchId)
                ->where('product_id', $productId)
                ->first();

            $availableQty = (float) ($sourceStock->quantity ?? 0);

            if ($availableQty + 0.0001 < $qty) {
                throw ValidationException::withMessages([
                    'quantity' => ["Insufficient stock in source branch. Available: {$availableQty}, requested: {$qty}."],
                ]);
            }

            $sourceStock->update([
                'quantity' => round($availableQty - $qty, 2),
            ]);

            $destStock = BranchStock::firstOrCreate(
                ['branch_id' => $toBranchId, 'product_id' => $productId],
                ['quantity' => 0]
            );

            $destStock->update([
                'quantity' => round((float) $destStock->quantity + $qty, 2),
            ]);

            $outMovement = StockMovement::create([
                'branch_id' => $fromBranchId,
                'product_id' => $productId,
                'type' => 'transfer_out',
                'reference_type' => 'branch_transfer',
                'reference_id' => $toBranchId,
                'quantity_change' => -$qty,
                'unit_cost' => null,
                'created_by' => $userId,
            ]);

            $inMovement = StockMovement::create([
                'branch_id' => $toBranchId,
                'product_id' => $productId,
                'type' => 'transfer_in',
                'reference_type' => 'branch_transfer',
                'reference_id' => $fromBranchId,
                'quantity_change' => $qty,
                'unit_cost' => null,
                'created_by' => $userId,
            ]);

            return [
                'out_movement' => $outMovement,
                'in_movement' => $inMovement,
            ];
        });
    }
}