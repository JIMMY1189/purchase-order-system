<?php

namespace App\Services;

use App\Models\BranchStock;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosSaleService
{
    /**
     * Record a POS sale atomically, deduct branch stock, and log `pos_sale` movements.
     *
     * @param  array{
     *     branch_id: int|string,
     *     invoice_number?: string|null,
     *     notes?: string|null,
     *     items: array<int, array{product_id: int|string, quantity: int|float|string, unit_price?: int|float|string|null}>
     * }  $data
     */
    public function checkout(array $data, ?int $userId = null): array
    {
        return DB::transaction(function () use ($data, $userId): array {
            $branchId = (int) $data['branch_id'];
            $movements = [];
            $subtotal = 0.0;

            foreach ($data['items'] as $index => $row) {
                $productId = (int) $row['product_id'];
                $qty = round((float) $row['quantity'], 2);

                if ($qty <= 0) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => ['Sale quantity must be greater than zero.'],
                    ]);
                }

                $stock = BranchStock::where('branch_id', $branchId)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->first();

                $available = (float) ($stock->quantity ?? 0);

                if ($available + 0.0001 < $qty) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => [
                            "Insufficient stock for Product #{$productId} in Branch #{$branchId}. Available: {$available}, requested: {$qty}.",
                        ],
                    ]);
                }

                $stock->update([
                    'quantity' => round($available - $qty, 2),
                ]);

                $product = Product::find($productId);
                $unitPrice = isset($row['unit_price']) && $row['unit_price'] !== null
                    ? round((float) $row['unit_price'], 2)
                    : (float) ($product->price ?? $product->unit_cost ?? 0);

                $subtotal = round($subtotal + ($qty * $unitPrice), 2);

                $movements[] = StockMovement::create([
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                    'type' => 'pos_sale',
                    'reference_type' => 'pos_invoice',
                    'reference_id' => null,
                    'quantity_change' => -$qty,
                    'unit_cost' => $product?->unit_cost !== null ? (float) $product->unit_cost : null,
                    'created_by' => $userId,
                ]);
            }

            return [
                'invoice_number' => $data['invoice_number'] ?? ('POS-' . now()->format('Ymd-His')),
                'branch_id' => $branchId,
                'subtotal' => $subtotal,
                'movements' => $movements,
            ];
        });
    }
}