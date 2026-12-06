<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderAndInventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createBranch(string $name = 'Main Branch', string $code = 'MB-01'): Branch
    {
        return Branch::create([
            'name' => $name,
            'code' => $code,
        ]);
    }

    private function createSupplier(string $name = 'Apex Supplies'): Supplier
    {
        return Supplier::create([
            'name' => $name,
        ]);
    }

    private function createProduct(string $name = 'Coffee Beans', string $sku = 'COF-001', float $cost = 10.00): Product
    {
        return Product::create([
            'name' => $name,
            'sku' => $sku,
            'unit_cost' => $cost,
            'price' => round($cost * 1.3, 2),
        ]);
    }

    public function test_po_approval_and_partial_then_full_grn_updates_stock_and_ledger(): void
    {
        $branch = $this->createBranch('Yangon Branch', 'YGN-01');
        $supplier = $this->createSupplier();
        $product = $this->createProduct('Espresso Roast', 'ESP-01', 15.00);

        // 1. Create PO (Draft)
        $createRes = $this->post(route('purchase-orders.store'), [
            'po_number' => 'PO-TEST-001',
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'order_date' => now()->toDateString(),
            'tax' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity_ordered' => 10,
                    'unit_cost' => 15.00,
                ],
            ],
        ]);

        $createRes->assertRedirect(route('purchase-orders.index'));

        $po = PurchaseOrder::where('po_number', 'PO-TEST-001')->firstOrFail();
        $this->assertSame('draft', $po->status);

        // 2. Approve PO
        $approveRes = $this->post(route('purchase-orders.approve', $po));
        $approveRes->assertRedirect(route('purchase-orders.index'));
        $this->assertSame('approved', $po->fresh()->status);

        $poItem = $po->items()->firstOrFail();

        // 3. Partial GRN (Receive 4 of 10)
        $grn1Res = $this->post(route('goods-receipts.store'), [
            'grn_number' => 'GRN-TEST-001',
            'purchase_order_id' => $po->id,
            'received_at' => now()->toDateTimeString(),
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received_now' => 4,
                ],
            ],
        ]);

        $grn1Res->assertRedirect(route('goods-receipts.index'));
        $this->assertSame('partially_received', $po->fresh()->status);
        $this->assertSame(4.0, (float) $poItem->fresh()->quantity_received);

        $stock = BranchStock::where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->firstOrFail();
        $this->assertSame(4.0, (float) $stock->quantity);

        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'type' => 'grn_in',
        ]);

        // 4. Remaining GRN (Receive 6 of 10 -> Full)
        $grn2Res = $this->post(route('goods-receipts.store'), [
            'grn_number' => 'GRN-TEST-002',
            'purchase_order_id' => $po->id,
            'received_at' => now()->toDateTimeString(),
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received_now' => 6,
                ],
            ],
        ]);

        $grn2Res->assertRedirect(route('goods-receipts.index'));
        $this->assertSame('received', $po->fresh()->status);
        $this->assertSame(10.0, (float) $poItem->fresh()->quantity_received);
        $this->assertSame(10.0, (float) $stock->fresh()->quantity);
    }

    public function test_over_receiving_is_rejected_without_mutating_stock(): void
    {
        $branch = $this->createBranch();
        $supplier = $this->createSupplier();
        $product = $this->createProduct('Matcha Powder', 'MAT-01', 20.00);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-OVER-001',
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'order_date' => now()->toDateString(),
            'status' => 'approved',
            'subtotal' => 100.00,
            'tax' => 0,
            'total_amount' => 100.00,
        ]);

        $poItem = $po->items()->create([
            'product_id' => $product->id,
            'quantity_ordered' => 5,
            'quantity_received' => 0,
            'unit_cost' => 20.00,
            'line_total' => 100.00,
        ]);

        $res = $this->post(route('goods-receipts.store'), [
            'grn_number' => 'GRN-OVER-001',
            'purchase_order_id' => $po->id,
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received_now' => 8,
                ],
            ],
        ]);

        $res->assertSessionHasErrors();
        $this->assertSame(0.0, (float) $poItem->fresh()->quantity_received);
        $this->assertDatabaseMissing('branch_stocks', [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_branch_stock_transfer_moves_stock_and_records_out_and_in_movements(): void
    {
        $fromBranch = $this->createBranch('Warehouse A', 'WH-A');
        $toBranch = $this->createBranch('Mandalay Store', 'MDY-01');
        $product = $this->createProduct('Green Tea', 'GRN-01', 8.00);

        BranchStock::create([
            'branch_id' => $fromBranch->id,
            'product_id' => $product->id,
            'quantity' => 25,
        ]);

        $res = $this->post(route('stock-transfers.store'), [
            'from_branch_id' => $fromBranch->id,
            'to_branch_id' => $toBranch->id,
            'product_id' => $product->id,
            'quantity' => 7,
            'notes' => 'Restock Mandalay',
        ]);

        $res->assertRedirect(route('stock-movements.index'));

        $fromStock = BranchStock::where('branch_id', $fromBranch->id)->where('product_id', $product->id)->firstOrFail();
        $toStock = BranchStock::where('branch_id', $toBranch->id)->where('product_id', $product->id)->firstOrFail();

        $this->assertSame(18.0, (float) $fromStock->quantity);
        $this->assertSame(7.0, (float) $toStock->quantity);

        $this->assertTrue(StockMovement::where('branch_id', $fromBranch->id)->where('type', 'transfer_out')->exists());
        $this->assertTrue(StockMovement::where('branch_id', $toBranch->id)->where('type', 'transfer_in')->exists());
    }

    public function test_pos_sale_deducts_stock_and_blocks_insufficient_stock(): void
    {
        $branch = $this->createBranch('POS Store', 'POS-01');
        $product = $this->createProduct('Latte Cup', 'LAT-01', 5.00);

        BranchStock::create([
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'quantity' => 6,
        ]);

        // Valid sale of 2
        $okRes = $this->post(route('pos.store'), [
            'branch_id' => $branch->id,
            'invoice_number' => 'POS-INV-001',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_price' => 8.00,
                ],
            ],
        ]);

        $okRes->assertRedirect();

        $stock = BranchStock::where('branch_id', $branch->id)->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(4.0, (float) $stock->quantity);
        $this->assertTrue(StockMovement::where('branch_id', $branch->id)->where('type', 'pos_sale')->exists());

        // Insufficient sale of 10 (only 4 left)
        $failRes = $this->post(route('pos.store'), [
            'branch_id' => $branch->id,
            'invoice_number' => 'POS-INV-002',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 10,
                    'unit_price' => 8.00,
                ],
            ],
        ]);

        $failRes->assertSessionHasErrors();
        $this->assertSame(4.0, (float) $stock->fresh()->quantity);
    }

    public function test_stock_adjustment_supports_in_and_out_and_blocks_negative_stock(): void
    {
        $branch = $this->createBranch('Audit Branch', 'AUD-01');
        $product = $this->createProduct('Sugar Pack', 'SUG-01', 3.00);

        // Adjustment IN
        $inRes = $this->post(route('stock-adjustments.store'), [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'direction' => 'in',
            'quantity' => 12,
            'reason' => 'Initial physical count',
        ]);

        $inRes->assertRedirect(route('stock-movements.index'));

        $stock = BranchStock::where('branch_id', $branch->id)->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(12.0, (float) $stock->quantity);
        $this->assertTrue(StockMovement::where('branch_id', $branch->id)->where('type', 'adjustment_in')->exists());

        // Adjustment OUT
        $outRes = $this->post(route('stock-adjustments.store'), [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'direction' => 'out',
            'quantity' => 3,
            'reason' => 'Damaged bags',
        ]);

        $outRes->assertRedirect(route('stock-movements.index'));
        $this->assertSame(9.0, (float) $stock->fresh()->quantity);
        $this->assertTrue(StockMovement::where('branch_id', $branch->id)->where('type', 'adjustment_out')->exists());

        // Over-adjustment OUT blocked
        $overOutRes = $this->post(route('stock-adjustments.store'), [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'direction' => 'out',
            'quantity' => 50,
            'reason' => 'Invalid excess write-off',
        ]);

        $overOutRes->assertSessionHasErrors();
        $this->assertSame(9.0, (float) $stock->fresh()->quantity);
    }
}