<?php

use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockTransferController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BranchStockController;
use App\Http\Controllers\PosSaleController;
use App\Http\Controllers\StockAdjustmentController;

Route::redirect('/', '/purchase-orders');

Route::resource('purchase-orders', PurchaseOrderController::class)->only(['index', 'create', 'store']);
Route::post('purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])
    ->name('purchase-orders.approve');

Route::resource('goods-receipts', GoodsReceiptController::class)->only(['index', 'create', 'store']);

Route::get('stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
Route::get('stock-transfers/create', [StockTransferController::class, 'create'])->name('stock-transfers.create');
Route::post('stock-transfers', [StockTransferController::class, 'store'])->name('stock-transfers.store');

Route::get('branch-stocks', [BranchStockController::class, 'index'])->name('branch-stocks.index');
Route::get('pos/create', [PosSaleController::class, 'create'])->name('pos.create');
Route::post('pos', [PosSaleController::class, 'store'])->name('pos.store');
Route::get('stock-adjustments/create', [StockAdjustmentController::class, 'create'])->name('stock-adjustments.create');
Route::post('stock-adjustments', [StockAdjustmentController::class, 'store'])->name('stock-adjustments.store');
Route::get('pos/{sale}/receipt', [PosSaleController::class, 'receipt'])->name('pos.receipt');