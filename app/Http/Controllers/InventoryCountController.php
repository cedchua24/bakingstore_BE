<?php

namespace App\Http\Controllers;

use App\Models\InventoryBalance;
use App\Models\InventoryCountItem;
use App\Models\InventoryCountSession;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryCountController extends Controller
{
    public function index(Request $request)
    {
        $query = InventoryCountSession::withCount('items')->latest();
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->integer('warehouse_id'));
        }
        return response()->json($query->paginate(min($request->integer('per_page', 25), 100)));
    }

    public function store(Request $request, InventoryService $inventory)
    {
        $validated = $request->validate([
            'warehouse_id' => 'nullable|integer',
            'user_id' => 'nullable|integer',
            'notes' => 'nullable|string',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'integer|distinct',
        ]);

        $session = DB::transaction(function () use ($validated, $inventory) {
            $warehouseId = $validated['warehouse_id'] ?? config('inventory.default_warehouse_id');
            $existingCount = InventoryCountSession::where('status', 'COUNTING')
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->first();
            if ($existingCount) {
                throw ValidationException::withMessages([
                    'warehouse_id' => "Physical inventory #{$existingCount->id} is already in progress for this warehouse.",
                ]);
            }

            $session = InventoryCountSession::create([
                'warehouse_id' => $warehouseId,
                'status' => 'COUNTING',
                'started_by' => $validated['user_id'] ?? null,
                'started_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $products = Product::query()
                ->when(!empty($validated['product_ids']), fn ($q) => $q->whereIn('id', $validated['product_ids']))
                ->where('disabled', 0)
                ->orderBy('product_name')
                ->get();

            foreach ($products as $product) {
                $balanceQuery = InventoryBalance::where('product_id', $product->id);
                $session->warehouse_id === null
                    ? $balanceQuery->whereNull('warehouse_id')
                    : $balanceQuery->where('warehouse_id', $session->warehouse_id);
                $balance = $balanceQuery->first();

                InventoryCountItem::create([
                    'inventory_count_session_id' => $session->id,
                    'product_id' => $product->id,
                    'expected_quantity_pc' => $balance ? $balance->quantity_pc : $inventory->legacyPieces($product),
                    'unit_cost_pc' => $inventory->unitCostPc($product),
                ]);
            }

            return $session;
        });

        return $this->show($session);
    }

    public function show(InventoryCountSession $inventoryCount)
    {
        $inventoryCount->load(['items.product']);
        $inventoryCount->items->each(function ($item) {
            $expected = (float) $item->expected_quantity_pc;
            $counted = $item->counted_quantity_pc === null ? null : (float) $item->counted_quantity_pc;
            $shortage = $counted === null ? null : max($expected - $counted, 0);
            $item->missing_quantity_pc = $shortage;
            $item->missing_percentage = $shortage === null || $expected <= 0
                ? 0
                : round(($shortage / $expected) * 100, 2);
        });
        return response()->json($inventoryCount);
    }

    public function updateItem(Request $request, InventoryCountSession $inventoryCount, InventoryCountItem $item)
    {
        if ($item->inventory_count_session_id !== $inventoryCount->id) {
            abort(404);
        }
        if ($inventoryCount->status !== 'COUNTING') {
            throw ValidationException::withMessages(['status' => 'Only a counting session can be edited.']);
        }

        $validated = $request->validate([
            'counted_quantity_pc' => 'required|numeric|min:0',
            'user_id' => 'nullable|integer',
        ]);
        $item->counted_quantity_pc = $validated['counted_quantity_pc'];
        $item->variance_quantity_pc = $validated['counted_quantity_pc'] - $item->expected_quantity_pc;
        $item->counted_by = $validated['user_id'] ?? null;
        $item->counted_at = now();
        $item->save();

        return response()->json($item->fresh('product'));
    }

    public function complete(Request $request, InventoryCountSession $inventoryCount, InventoryService $inventory)
    {
        $validated = $request->validate(['user_id' => 'nullable|integer']);

        DB::transaction(function () use ($inventoryCount, $inventory, $validated) {
            $session = InventoryCountSession::whereKey($inventoryCount->id)->lockForUpdate()->firstOrFail();
            if ($session->status === 'COMPLETED') {
                return;
            }
            if ($session->status !== 'COUNTING') {
                throw ValidationException::withMessages(['status' => 'Inventory session is not open for counting.']);
            }

            $items = InventoryCountItem::where('inventory_count_session_id', $session->id)->lockForUpdate()->get();
            if ($items->contains(fn ($item) => $item->counted_quantity_pc === null)) {
                throw ValidationException::withMessages(['items' => 'Every product must be counted before completion.']);
            }

            foreach ($items as $item) {
                $variance = (float) $item->counted_quantity_pc - (float) $item->expected_quantity_pc;
                $item->variance_quantity_pc = $variance;
                $item->save();
                if (abs($variance) < 0.0001) {
                    continue;
                }

                $product = Product::findOrFail($item->product_id);
                $inventory->applyMovement(
                    $product,
                    $variance < 0 ? 'INVENTORY_SHORTAGE' : 'INVENTORY_OVERAGE',
                    $variance,
                    $session->warehouse_id,
                    'INVENTORY_COUNT_ITEM',
                    (int) $item->id,
                    $validated['user_id'] ?? $item->counted_by,
                    (float) $item->unit_cost_pc,
                    $session->notes,
                    'inventory-count-item:'.$item->id
                );
            }

            $session->status = 'COMPLETED';
            $session->completed_by = $validated['user_id'] ?? null;
            $session->completed_at = now();
            $session->inventory_posted_at = now();
            $session->save();
        }, 3);

        return $this->show($inventoryCount->fresh());
    }

    public function cancel(InventoryCountSession $inventoryCount)
    {
        if ($inventoryCount->status === 'COMPLETED') {
            throw ValidationException::withMessages(['status' => 'A completed count must be reversed, not cancelled.']);
        }
        $inventoryCount->status = 'CANCELLED';
        $inventoryCount->save();
        return response()->json($inventoryCount);
    }
}
