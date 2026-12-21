# Piece-based inventory ledger

The inventory ledger stores every balance and movement in pieces. `products.quantity`
remains the pieces-per-pack conversion factor; boxes and loose pieces are derived at
read time.

## Deployment

1. Back up the database.
2. Set `INVENTORY_DEFAULT_WAREHOUSE_ID` to the warehouse that currently owns the
   global `products.stock` / `products.stock_pc` balance.
3. Run `php artisan migrate`.
4. Preview the opening balance with `php artisan inventory:backfill {warehouse_id}`.
5. Verify the preview, then run `php artisan inventory:backfill {warehouse_id} --commit`.
6. Open `/inventory` in the React portal and compare balances with the legacy
   product list before allowing physical counts.

Migration `2026_12_20_000700` restores legacy single-unit products that had a
positive `stock_legacy` balance but a zero `stock_pc`. It also repairs a zero
opening balance created before the correction. Run all migrations before the
opening-balance preview. Migration `2026_12_20_000800` then removes the obsolete
`products.stock` compatibility column.

The backfill is idempotent. Its opening movements use a unique key per warehouse
and product, so rerunning it does not duplicate opening balances.

`products.stock` is removed after its original value is preserved in
`stock_legacy`. `products.stock_pc` is the only current product balance. APIs that
still need a full-pack value derive it at read time with
`FLOOR(stock_pc / quantity)`; no second inventory balance is stored.

## Movement sources

| Operation | Movement | Reference |
| --- | --- | --- |
| Customer order line | `SALE` | `SHOP_ORDER` |
| Inter-branch order line | `TRANSFER_OUT` / `TRANSFER_IN` | `SHOP_ORDER` |
| Supplier receipt | `PURCHASE_RECEIPT` | `ORDER_SUPPLIER` |
| Inventory variance | `INVENTORY_SHORTAGE` / `INVENTORY_OVERAGE` | `INVENTORY_COUNT_ITEM` |
| Spoilage | `SPOILAGE` | `SPOILAGE` |
| Supplier return | `RETURN_TO_SUPPLIER` / `REVERSAL` | `RETURN_TO_SELLER` |
| Existing modify-stock form | adjustment type derived from `stock_order.type` | `STOCK_ORDER` |

All stock-moving controllers update `products.stock_pc` and mirror the change into
the immutable inventory ledger. `stock_order.stock` and `order_supplier.stock` remain
transaction/snapshot fields in their own tables; they are not product balances.
Physical-count code writes through `InventoryService`, which updates the ledger,
balance, and `products.stock_pc` in one database transaction.

## Operational rules

- Do not edit or delete posted `inventory_movements`.
- Correct posted activity with a `REVERSAL` and a replacement movement.
- A PO changes stock only when received.
- An inter-branch order reduces the source on dispatch and increases the destination
  on receipt.
- Physical counts save every product, including zero-variance items.
- Starting a count locks that warehouse from another count; stock-moving workflows
  must reject changes until the count is completed or cancelled.
- Monthly shortage rates are weighted by each completed count's frozen expected
  piece quantity; percentages are never added together.
