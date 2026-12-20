<?php

namespace App\Services;

use App\Models\InventoryBalance;
use App\Models\InventoryMovement;
use App\Models\InventoryMovementType;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function isReady(): bool
    {
        return Schema::hasTable('inventory_balances')
            && Schema::hasTable('inventory_movements')
            && Schema::hasTable('inventory_movement_types');
    }

    public function legacyAdjustmentType(?string $legacyType, float $changePc): string
    {
        return match (strtoupper(trim((string) $legacyType))) {
            'INVENTORY' => $changePc < 0 ? 'INVENTORY_SHORTAGE' : 'INVENTORY_OVERAGE',
            'SPOILAGE' => 'SPOILAGE',
            'REPACK' => $changePc < 0 ? 'REPACK_LOSS' : 'REPACK_IN',
            'RTS', 'RETURN_TO_SELLER', 'RETURN_TO_SUPPLIER' => 'RETURN_TO_SUPPLIER',
            default => 'MANUAL_ADJUSTMENT',
        };
    }

    public function piecesPerPack(Product $product): int
    {
        return max((int) $product->quantity, 1);
    }

    public function legacyPieces(Product $product): float
    {
        if ($this->piecesPerPack($product) === 1) {
            return $product->stock_pc !== null
                ? (float) $product->stock_pc
                : (float) $product->getRawOriginal('stock');
        }

        return (float) ($product->stock_pc ?? ((float) $product->stock * $this->piecesPerPack($product)));
    }

    public function toPieces(Product $product, float $quantity, string $unit): float
    {
        return strtoupper($unit) === 'PC'
            ? $quantity
            : $quantity * $this->piecesPerPack($product);
    }

    public function assertWarehouseNotCounting(?int $warehouseId): void
    {
        if (!Schema::hasTable('inventory_count_sessions')) {
            return;
        }

        $query = DB::table('inventory_count_sessions')->where('status', 'COUNTING');
        $warehouseId === null
            ? $query->whereNull('warehouse_id')
            : $query->where('warehouse_id', $warehouseId);

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'inventory' => 'Stock is locked while a physical inventory count is in progress for this warehouse.',
            ]);
        }
    }

    public function movementIdForKey(string $idempotencyKey): ?int
    {
        if (!$this->isReady()) {
            return null;
        }

        return InventoryMovement::where('idempotency_key', $idempotencyKey)->value('id');
    }

    public function applyMovement(
        Product $product,
        string $typeCode,
        float $quantityChangePc,
        ?int $warehouseId,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?float $unitCostPc = null,
        ?string $reason = null,
        ?string $idempotencyKey = null,
        ?int $reversalOfMovementId = null,
        bool $syncLegacyProduct = true
    ): InventoryMovement {
        return DB::transaction(function () use (
            $product, $typeCode, $quantityChangePc, $warehouseId, $referenceType, $referenceId,
            $userId, $unitCostPc, $reason, $idempotencyKey, $reversalOfMovementId, $syncLegacyProduct
        ) {
            if (!in_array($typeCode, ['INVENTORY_SHORTAGE', 'INVENTORY_OVERAGE'], true)) {
                $this->assertWarehouseNotCounting($warehouseId);
            }

            if ($idempotencyKey) {
                $existing = InventoryMovement::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $lockedProduct = Product::whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $isLegacyLocation = $warehouseId === null
                || (string) $warehouseId === (string) config('inventory.default_warehouse_id');
            $balance = $this->lockedBalance(
                $lockedProduct,
                $warehouseId,
                $isLegacyLocation ? $this->legacyPieces($lockedProduct) : 0
            );
            $before = (float) $balance->quantity_pc;
            $after = $before + $quantityChangePc;

            if ($after < 0 && !config('inventory.allow_negative_stock')) {
                throw ValidationException::withMessages([
                    'quantity' => "Insufficient inventory for {$lockedProduct->product_name}. Available: {$before} pc.",
                ]);
            }

            $movement = $this->createMovement(
                $lockedProduct, $typeCode, $quantityChangePc, $before, $after, $warehouseId,
                $referenceType, $referenceId, $userId, $unitCostPc, $reason,
                $idempotencyKey, $reversalOfMovementId
            );

            $balance->quantity_pc = $after;
            $balance->save();
            if ($syncLegacyProduct) {
                $this->syncLegacyProduct($lockedProduct, $after);
            }

            return $movement;
        }, 3);
    }

    /**
     * Records a stock change already performed by legacy controller code. This is
     * intentionally transitional: new code should call applyMovement instead.
     */
    public function mirrorLegacyChange(
        Product $product,
        string $typeCode,
        float $beforePc,
        float $afterPc,
        ?int $warehouseId,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?float $unitCostPc = null,
        ?string $reason = null,
        ?string $idempotencyKey = null,
        ?int $reversalOfMovementId = null
    ): InventoryMovement {
        if (!$this->isReady()) {
            // Allows the code and migrations to be deployed independently.
            return new InventoryMovement([
                'product_id' => $product->id,
                'quantity_change_pc' => $afterPc - $beforePc,
                'quantity_before_pc' => $beforePc,
                'quantity_after_pc' => $afterPc,
            ]);
        }

        return DB::transaction(function () use (
            $product, $typeCode, $beforePc, $afterPc, $warehouseId, $referenceType,
            $referenceId, $userId, $unitCostPc, $reason, $idempotencyKey, $reversalOfMovementId
        ) {
            if ($idempotencyKey) {
                $existing = InventoryMovement::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $balance = $this->lockedBalance($product, $warehouseId, $beforePc);
            $ledgerBefore = (float) $balance->quantity_pc;

            if (abs($ledgerBefore - $beforePc) > 0.0001) {
                $this->createMovement(
                    $product, 'BALANCE_RECONCILIATION', $beforePc - $ledgerBefore,
                    $ledgerBefore, $beforePc, $warehouseId, 'PRODUCT', (int) $product->id,
                    $userId, $unitCostPc, 'Automatic reconciliation while adopting the inventory ledger',
                    null, null
                );
            }

            $movement = $this->createMovement(
                $product, $typeCode, $afterPc - $beforePc, $beforePc, $afterPc,
                $warehouseId, $referenceType, $referenceId, $userId, $unitCostPc,
                $reason, $idempotencyKey, $reversalOfMovementId
            );

            $balance->quantity_pc = $afterPc;
            $balance->save();

            return $movement;
        }, 3);
    }

    public function initializeOpeningBalance(Product $product, ?int $warehouseId, ?int $userId = null): InventoryMovement
    {
        $key = 'opening-balance:'.($warehouseId ?? 'legacy').':'.$product->id;
        $existing = InventoryMovement::where('idempotency_key', $key)->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($product, $warehouseId, $userId, $key) {
            $quantity = $this->legacyPieces($product);
            $balance = $this->lockedBalance($product, $warehouseId, 0);
            $before = (float) $balance->quantity_pc;
            $movement = $this->createMovement(
                $product, 'OPENING_BALANCE', $quantity - $before, $before, $quantity,
                $warehouseId, 'PRODUCT', (int) $product->id, $userId,
                $this->unitCostPc($product), 'Inventory ledger opening balance', $key, null
            );
            $balance->quantity_pc = $quantity;
            $balance->save();
            return $movement;
        }, 3);
    }

    public function unitCostPc(Product $product): float
    {
        return (float) $product->price / $this->piecesPerPack($product);
    }

    private function lockedBalance(Product $product, ?int $warehouseId, float $initialQuantity): InventoryBalance
    {
        $query = InventoryBalance::where('product_id', $product->id);
        $warehouseId === null ? $query->whereNull('warehouse_id') : $query->where('warehouse_id', $warehouseId);
        $balance = $query->lockForUpdate()->first();

        if (!$balance) {
            $balance = InventoryBalance::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $product->id,
                'quantity_pc' => $initialQuantity,
                'reserved_quantity_pc' => 0,
            ]);
        }

        return $balance;
    }

    private function createMovement(
        Product $product,
        string $typeCode,
        float $change,
        float $before,
        float $after,
        ?int $warehouseId,
        ?string $referenceType,
        ?int $referenceId,
        ?int $userId,
        ?float $unitCostPc,
        ?string $reason,
        ?string $idempotencyKey,
        ?int $reversalOfMovementId
    ): InventoryMovement {
        $type = InventoryMovementType::where('code', $typeCode)->firstOrFail();

        return InventoryMovement::create([
            'inventory_movement_type_id' => $type->id,
            'warehouse_id' => $warehouseId,
            'product_id' => $product->id,
            'quantity_change_pc' => $change,
            'quantity_before_pc' => $before,
            'quantity_after_pc' => $after,
            'unit_cost_pc' => $unitCostPc,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'reversal_of_movement_id' => $reversalOfMovementId,
            'idempotency_key' => $idempotencyKey,
            'reason' => $reason,
            'user_id' => $userId,
            'occurred_at' => now(),
        ]);
    }

    private function syncLegacyProduct(Product $product, float $quantityPc): void
    {
        $pieces = max((int) round($quantityPc), 0);
        $product->stock_pc = $pieces;
        $product->save();
    }
}
