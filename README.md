# Multi-Branch Inventory, Purchase Order, GRN & POS System

A service-oriented inventory and retail operations web application built with **Laravel**, **PHP**, **MySQL**, and **Tailwind CSS**, designed for multi-branch stock control, purchase order fulfillment, point-of-sale checkout, stock adjustments, and full audit trail tracking.

## Key Features

- **Purchase Order (PO) Lifecycle**: Create POs (`draft`), approve them (`approved`), and transition through `partially_received` to `received` as goods arrive.
- **Goods Receipt Notes (GRN)**: Support both partial and full deliveries with remaining-quantity tracking and over-receiving protection.
- **Branch Stock Overview (`/branch-stocks`)**: View real-time branch stock quantities, unit costs, estimated stock values, and stock health badges (`Healthy`, `Low Stock`, `Out of Stock`).
- **Inter-Branch Stock Transfers (`/stock-transfers/create`)**: Move stock atomically between branches while recording balanced `transfer_out` and `transfer_in` entries.
- **POS Checkout (`/pos/create`)**: Deduct branch inventory on sales with live stock lookup, line totals, and insufficient-stock validation (`pos_sale` ledger entries).
- **Stock Adjustments (`/stock-adjustments/create`)**: Handle physical count corrections, damage, or shrinkage via `adjustment_in` and `adjustment_out` entries while preventing negative stock.
- **Stock Movement Ledger (`/stock-movements`)**: Filterable audit log across branches, products, and movement types (`grn_in`, `transfer_out`, `transfer_in`, `pos_sale`, `adjustment_in`, `adjustment_out`).

## Architecture & Data Integrity

- **Service Layer**: Business workflows are encapsulated in dedicated service classes (`PurchaseOrderReceivingService`, `StockTransferService`, `PosSaleService`, `StockAdjustmentService`) rather than bloating controllers.
- **Atomic Transactions & Pessimistic Locking**: Critical stock updates execute inside `DB::transaction` with `lockForUpdate()` to prevent race conditions, partial writes, and negative inventory.
- **Dual Web & JSON Support**: Controllers support standard Blade views for operators as well as JSON responses when requested.

## Main Routes

| Route | Purpose |
| --- | --- |
| `/purchase-orders` | List and approve Purchase Orders |
| `/purchase-orders/create` | Create a new Purchase Order |
| `/goods-receipts` | View posted Goods Receipts |
| `/goods-receipts/create` | Receive partial or full PO items via GRN |
| `/stock-movements` | Audit stock movement ledger with filters |
| `/stock-transfers/create` | Transfer stock between branches |
| `/branch-stocks` | Branch stock balances and valuation overview |
| `/pos/create` | POS sales checkout screen |
| `/stock-adjustments/create` | Increase or decrease stock with reason notes |

## Local Setup

```bash
composer install
cp .env.example .env
php artisan key:generate