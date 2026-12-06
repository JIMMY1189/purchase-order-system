<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $ygnMain = Branch::firstOrCreate(
            ['code' => 'YGN-01'],
            ['name' => 'Yangon Main Branch']
        );

        $mdyBranch = Branch::firstOrCreate(
            ['code' => 'MDY-01'],
            ['name' => 'Mandalay Branch']
        );

        $nptBranch = Branch::firstOrCreate(
            ['code' => 'NPT-01'],
            ['name' => 'Nay Pyi Taw Branch']
        );

        $supplierA = Supplier::firstOrCreate(
            ['name' => 'Apex Wholesale & Distribution']
        );

        $supplierB = Supplier::firstOrCreate(
            ['name' => 'Golden Myanmar Trading']
        );

        $hasSku = Schema::hasColumn('products', 'sku');
        $hasUnitCost = Schema::hasColumn('products', 'unit_cost');
        $hasCost = Schema::hasColumn('products', 'cost');
        $hasPrice = Schema::hasColumn('products', 'price');
        $hasReorder = Schema::hasColumn('products', 'reorder_level');

        $products = [
            ['sku' => 'COF-001', 'name' => 'Arabica Coffee Beans (1kg)', 'cost' => 14.00, 'price' => 21.00, 'reorder' => 10],
            ['sku' => 'TEA-001', 'name' => 'Organic Green Tea Leaves (500g)', 'cost' => 8.50, 'price' => 13.00, 'reorder' => 12],
            ['sku' => 'MLK-001', 'name' => 'Barista Oat Milk (1L)', 'cost' => 3.20, 'price' => 5.00, 'reorder' => 15],
            ['sku' => 'SYR-001', 'name' => 'Caramel Flavor Syrup (750ml)', 'cost' => 6.00, 'price' => 9.50, 'reorder' => 8],
            ['sku' => 'CUP-001', 'name' => 'Double-Wall Paper Cups (Pack of 50)', 'cost' => 4.50, 'price' => 7.00, 'reorder' => 10],
        ];

        $createdProducts = [];
        foreach ($products as $item) {
            $lookup = $hasSku ? ['sku' => $item['sku']] : ['name' => $item['name']];
            $values = ['name' => $item['name']];

            if ($hasSku) {
                $values['sku'] = $item['sku'];
            }
            if ($hasUnitCost) {
                $values['unit_cost'] = $item['cost'];
            }
            if ($hasCost) {
                $values['cost'] = $item['cost'];
            }
            if ($hasPrice) {
                $values['price'] = $item['price'];
            }
            if ($hasReorder) {
                $values['reorder_level'] = $item['reorder'];
            }

            $createdProducts[$item['sku']] = Product::firstOrCreate($lookup, $values);
        }

        $initialStocks = [
            [$ygnMain->id, 'COF-001', 40],
            [$ygnMain->id, 'TEA-001', 25],
            [$ygnMain->id, 'MLK-001', 60],
            [$ygnMain->id, 'SYR-001', 6],
            [$ygnMain->id, 'CUP-001', 35],
            [$mdyBranch->id, 'COF-001', 15],
            [$mdyBranch->id, 'MLK-001', 20],
            [$nptBranch->id, 'TEA-001', 10],
        ];

        foreach ($initialStocks as [$branchId, $sku, $qty]) {
            $product = $createdProducts[$sku] ?? null;
            if (! $product) {
                continue;
            }

            BranchStock::updateOrCreate(
                [
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                ],
                [
                    'quantity' => $qty,
                ]
            );
        }

        $coffee = $createdProducts['COF-001'];
        $milk = $createdProducts['MLK-001'];

        $po = PurchaseOrder::firstOrCreate(
            ['po_number' => 'PO-SEED-001'],
            [
                'branch_id' => $ygnMain->id,
                'supplier_id' => $supplierA->id,
                'order_date' => now()->toDateString(),
                'status' => 'approved',
                'subtotal' => 204.00,
                'tax' => 0.00,
                'total_amount' => 204.00,
            ]
        );

        if ($po->items()->count() === 0) {
            $po->items()->create([
                'product_id' => $coffee->id,
                'quantity_ordered' => 10,
                'quantity_received' => 0,
                'unit_cost' => 14.00,
                'line_total' => 140.00,
            ]);

            $po->items()->create([
                'product_id' => $milk->id,
                'quantity_ordered' => 20,
                'quantity_received' => 0,
                'unit_cost' => 3.20,
                'line_total' => 64.00,
            ]);
        }

        $syrup = $createdProducts['SYR-001'];
        $draftPo = PurchaseOrder::firstOrCreate(
            ['po_number' => 'PO-SEED-002'],
            [
                'branch_id' => $mdyBranch->id,
                'supplier_id' => $supplierB->id,
                'order_date' => now()->toDateString(),
                'status' => 'draft',
                'subtotal' => 90.00,
                'tax' => 0.00,
                'total_amount' => 90.00,
            ]
        );

        if ($draftPo->items()->count() === 0) {
            $draftPo->items()->create([
                'product_id' => $syrup->id,
                'quantity_ordered' => 15,
                'quantity_received' => 0,
                'unit_cost' => 6.00,
                'line_total' => 90.00,
            ]);
        }
    }
}