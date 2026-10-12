<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustodyStock;
use App\Models\CustodyMovement;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CustodyService
{
    /**
     * Receive wood custody from a client company.
     */
    public function receiveCustody(
        Customer $company,
        string $woodType,
        ?string $dimensions,
        string $unit,
        float $quantity,
        ?string $notes = null
    ): CustodyStock {
        return DB::transaction(function () use ($company, $woodType, $dimensions, $unit, $quantity, $notes) {
            $stock = CustodyStock::firstOrCreate(
                [
                    'customer_id' => $company->id,
                    'wood_type'   => $woodType,
                    'dimensions'  => $dimensions,
                ],
                [
                    'unit'          => $unit,
                    'received_qty'  => 0,
                    'used_qty'      => 0,
                    'returned_qty'  => 0,
                    'waste_qty'     => 0,
                    'remaining_qty' => 0,
                    'notes'         => $notes,
                ]
            );

            $stock->increment('received_qty', $quantity);
            $stock->increment('remaining_qty', $quantity);

            CustodyMovement::create([
                'custody_stock_id' => $stock->id,
                'movement_type'    => 'receive',
                'quantity'         => $quantity,
                'notes'            => $notes ?? "استلام خشب أمانة من شركة {$company->name}",
                'user_id'          => Auth::id(),
            ]);

            audit_log('custody_receive', 'custody', $stock, "استلام أمانة خشب {$woodType} بكمية {$quantity} من {$company->name}");

            return $stock;
        });
    }

    /**
     * Deduct company custody wood for an order.
     */
    public function deductForWorkOrder(WorkOrder $order): void
    {
        DB::transaction(function () use ($order) {
            $materials = $order->materials()->where('source', 'custody')->get();

            foreach ($materials as $mat) {
                if (!$mat->custody_stock_id) continue;

                $stock = CustodyStock::lockForUpdate()->find($mat->custody_stock_id);
                if (!$stock) continue;

                $qty = (float) $mat->quantity;
                $stock->increment('used_qty', $qty);
                $stock->decrement('remaining_qty', $qty);

                CustodyMovement::create([
                    'custody_stock_id' => $stock->id,
                    'movement_type'    => 'issue_to_order',
                    'quantity'         => $qty,
                    'work_order_id'    => $order->id,
                    'notes'            => "صرف من أمانة خشب الشركة لأمر الشغل رقم {$order->order_number}",
                    'user_id'          => Auth::id(),
                ]);
            }
        });
    }

    /**
     * Return remaining wood custody to company.
     */
    public function returnToCompany(CustodyStock $stock, float $quantity, ?string $notes = null): CustodyMovement
    {
        return DB::transaction(function () use ($stock, $quantity, $notes) {
            $stock = CustodyStock::lockForUpdate()->find($stock->id);
            $stock->increment('returned_qty', $quantity);
            $stock->decrement('remaining_qty', $quantity);

            $movement = CustodyMovement::create([
                'custody_stock_id' => $stock->id,
                'movement_type'    => 'return_to_company',
                'quantity'         => $quantity,
                'notes'            => $notes ?? "إرجاع خشب أمانة متبقي للشركة",
                'user_id'          => Auth::id(),
            ]);

            audit_log('custody_return', 'custody', $stock, "إرجاع {$quantity} من أمانة الخشب للشركة {$stock->customer->name}");

            return $movement;
        });
    }

    /**
     * Record wood custody waste.
     */
    public function recordWaste(CustodyStock $stock, float $quantity, ?string $notes = null): CustodyMovement
    {
        return DB::transaction(function () use ($stock, $quantity, $notes) {
            $stock = CustodyStock::lockForUpdate()->find($stock->id);
            $stock->increment('waste_qty', $quantity);
            $stock->decrement('remaining_qty', $quantity);

            $movement = CustodyMovement::create([
                'custody_stock_id' => $stock->id,
                'movement_type'    => 'waste',
                'quantity'         => $quantity,
                'notes'            => $notes ?? "تسجيل هالك خشب أمانة",
                'user_id'          => Auth::id(),
            ]);

            audit_log('custody_waste', 'custody', $stock, "تسجيل هالك {$quantity} من خشب أمانة الشركة {$stock->customer->name}");

            return $movement;
        });
    }
}
