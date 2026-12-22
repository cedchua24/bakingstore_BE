<?php

namespace App\Http\Controllers;

use App\Models\InventoryBalance;
use App\Models\InventoryMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function balances(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'nullable|integer',
            'search' => 'nullable|string|max:100',
            'per_page' => 'nullable|integer|min:1|max:200',
        ]);

        $query = InventoryBalance::query()
            ->join('products as p', 'p.id', '=', 'inventory_balances.product_id')
            ->leftJoin('warehouse as w', 'w.id', '=', 'inventory_balances.warehouse_id')
            ->select([
                'inventory_balances.*',
                'p.product_name', 'p.quantity as pieces_per_pack', 'p.price',
                'p.packaging', 'p.variation', 'w.warehouse_name',
            ])
            ->selectRaw('MOD(inventory_balances.quantity_pc, GREATEST(p.quantity, 1)) as loose_pc')
            ->selectRaw('(inventory_balances.quantity_pc - inventory_balances.reserved_quantity_pc) as available_quantity_pc');

        if (array_key_exists('warehouse_id', $validated)) {
            $validated['warehouse_id'] === null
                ? $query->whereNull('inventory_balances.warehouse_id')
                : $query->where('inventory_balances.warehouse_id', $validated['warehouse_id']);
        }

        if (!empty($validated['search'])) {
            $query->where('p.product_name', 'like', '%'.$validated['search'].'%');
        }

        return response()->json($query->orderBy('p.product_name')->paginate($validated['per_page'] ?? 50));
    }

    public function movements(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'nullable|integer',
            'product_id' => 'nullable|integer',
            'search' => 'nullable|string|max:100',
            'source_shop_transaction_id' => 'nullable|integer',
            'type' => 'nullable|string|max:50',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'all_dates' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:200',
        ]);

        // Movement history is an operational, daily view by default. Callers
        // that need the complete audit history must request all_dates=true.
        if (empty($validated['all_dates'])
            && empty($validated['date_from'])
            && empty($validated['date_to'])) {
            $validated['date_from'] = now()->toDateString();
            $validated['date_to'] = now()->toDateString();
        }

        $query = InventoryMovement::query()
            ->join('inventory_movement_types as imt', 'imt.id', '=', 'inventory_movements.inventory_movement_type_id')
            ->join('products as p', 'p.id', '=', 'inventory_movements.product_id')
            ->leftJoin('warehouse as w', 'w.id', '=', 'inventory_movements.warehouse_id')
            ->leftJoin('users as u', 'u.id', '=', 'inventory_movements.user_id')
            ->leftJoin('shop_order as source_so', function ($join) {
                $join->on('source_so.id', '=', 'inventory_movements.reference_id')
                    ->where('inventory_movements.reference_type', '=', 'SHOP_ORDER');
            })
            ->leftJoin('order_supplier as source_os', function ($join) {
                $join->on('source_os.id', '=', 'inventory_movements.reference_id')
                    ->where('inventory_movements.reference_type', '=', 'ORDER_SUPPLIER');
            })
            ->select([
                'inventory_movements.*', 'imt.code as movement_type', 'imt.name as movement_name',
                'p.product_name', 'p.quantity as pieces_per_pack', 'p.packaging',
                'w.warehouse_name', 'u.name as user_name',
                'source_so.shop_transaction_id as source_shop_transaction_id',
                'source_os.order_supplier_transaction_id as source_supplier_transaction_id',
            ]);

        if (isset($validated['warehouse_id'])) {
            $query->where('inventory_movements.warehouse_id', $validated['warehouse_id']);
        }
        if (isset($validated['product_id'])) {
            $query->where('inventory_movements.product_id', $validated['product_id']);
        }
        if (!empty($validated['search'])) {
            $query->where('p.product_name', 'like', '%'.$validated['search'].'%');
        }
        if (isset($validated['source_shop_transaction_id'])) {
            $query->where('source_so.shop_transaction_id', $validated['source_shop_transaction_id']);
        }
        if (!empty($validated['type'])) {
            $query->where('imt.code', $validated['type']);
        }
        if (!empty($validated['date_from'])) {
            $query->whereDate('inventory_movements.occurred_at', '>=', $validated['date_from']);
        }
        if (!empty($validated['date_to'])) {
            $query->whereDate('inventory_movements.occurred_at', '<=', $validated['date_to']);
        }

        return response()->json($query->latest('inventory_movements.occurred_at')->paginate($validated['per_page'] ?? 50));
    }

    public function summary(Request $request)
    {
        $validated = $request->validate(['warehouse_id' => 'nullable|integer']);

        $balances = DB::table('inventory_balances as ib')
            ->join('products as p', 'p.id', '=', 'ib.product_id')
            ->when(isset($validated['warehouse_id']), fn ($q) => $q->where('ib.warehouse_id', $validated['warehouse_id']))
            ->selectRaw('COUNT(*) as product_count')
            ->selectRaw('COALESCE(SUM(ib.quantity_pc), 0) as total_quantity_pc')
            ->selectRaw('COALESCE(SUM(ib.reserved_quantity_pc), 0) as reserved_quantity_pc')
            ->selectRaw('COALESCE(SUM(ib.quantity_pc * (p.price / GREATEST(p.quantity, 1))), 0) as inventory_value')
            ->first();

        $shortage = DB::table('inventory_movements as im')
            ->join('inventory_movement_types as imt', 'imt.id', '=', 'im.inventory_movement_type_id')
            ->when(isset($validated['warehouse_id']), fn ($q) => $q->where('im.warehouse_id', $validated['warehouse_id']))
            ->where('imt.code', 'INVENTORY_SHORTAGE')
            ->whereBetween('im.occurred_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->selectRaw('COALESCE(SUM(ABS(im.quantity_change_pc)), 0) as quantity_pc')
            ->selectRaw('COALESCE(SUM(ABS(im.quantity_change_pc) * COALESCE(im.unit_cost_pc, 0)), 0) as value')
            ->first();

        $countAccuracy = DB::table('inventory_count_items as ici')
            ->join('inventory_count_sessions as ics', 'ics.id', '=', 'ici.inventory_count_session_id')
            ->when(isset($validated['warehouse_id']), fn ($q) => $q->where('ics.warehouse_id', $validated['warehouse_id']))
            ->where('ics.status', 'COMPLETED')
            ->whereBetween('ics.completed_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->selectRaw('COALESCE(SUM(ici.expected_quantity_pc), 0) as expected_quantity_pc')
            ->selectRaw('COALESCE(SUM(GREATEST(ici.expected_quantity_pc - ici.counted_quantity_pc, 0)), 0) as shortage_quantity_pc')
            ->first();
        $expectedQuantity = (float) $countAccuracy->expected_quantity_pc;
        $countShortage = (float) $countAccuracy->shortage_quantity_pc;
        $shortagePercentage = $expectedQuantity > 0
            ? round(($countShortage / $expectedQuantity) * 100, 2)
            : 0;

        return response()->json([
            'product_count' => (int) $balances->product_count,
            'total_quantity_pc' => (float) $balances->total_quantity_pc,
            'reserved_quantity_pc' => (float) $balances->reserved_quantity_pc,
            'available_quantity_pc' => (float) $balances->total_quantity_pc - (float) $balances->reserved_quantity_pc,
            'inventory_value' => (float) $balances->inventory_value,
            'month_shortage_quantity_pc' => (float) $shortage->quantity_pc,
            'month_shortage_value' => (float) $shortage->value,
            'month_count_expected_quantity_pc' => $expectedQuantity,
            'month_count_shortage_percentage' => $shortagePercentage,
            'month_count_accuracy_percentage' => round(100 - $shortagePercentage, 2),
        ]);
    }
}
