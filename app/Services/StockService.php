<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockMovement;
use App\Models\WorkOrder;
use App\Models\WorkOrderMaterial;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class StockService
{
    /**
     * Deduct materials for a work order from our inventory.
     */
    public function deductForWorkOrder(WorkOrder $order): void
    {
        if ($order->stock_deducted) {
            return;
        }

        DB::transaction(function () use ($order) {
            $materials = $order->materials()->where('source', 'our_stock')->get();

            foreach ($materials as $mat) {
                if (!$mat->item_id) continue;

                $item = Item::lockForUpdate()->find($mat->item_id);
                if (!$item) continue;

                $stockBefore = (float) $item->current_stock;
                $qty = (float) $mat->quantity;
                $stockAfter = $stockBefore - $qty;

                // Update current stock
                $item->current_stock = $stockAfter;
                $item->save();

                // Create movement record
                StockMovement::create([
                    'item_id'        => $item->id,
                    'movement_type'  => 'issue_to_order',
                    'quantity'       => $qty,
                    'unit_cost'      => $item->cost_price,
                    'total_cost'     => $qty * $item->cost_price,
                    'stock_before'   => $stockBefore,
                    'stock_after'    => $stockAfter,
                    'reference_type' => WorkOrder::class,
                    'reference_id'   => $order->id,
                    'reason'         => "صرف لأمر الشغل رقم {$order->order_number}",
                    'user_id'        => Auth::id(),
                ]);
            }

            $order->stock_deducted = true;
            $order->save();

            audit_log('stock_deduct', 'inventory', $order, "خصم خامات أمر الشغل رقم {$order->order_number} من المخزن");
        });
    }

    /**
     * Reverse stock deduction if an order is cancelled.
     */
    public function reverseForWorkOrder(WorkOrder $order): void
    {
        if (!$order->stock_deducted) {
            return;
        }

        DB::transaction(function () use ($order) {
            $materials = $order->materials()->where('source', 'our_stock')->get();

            foreach ($materials as $mat) {
                if (!$mat->item_id) continue;

                $item = Item::lockForUpdate()->find($mat->item_id);
                if (!$item) continue;

                $stockBefore = (float) $item->current_stock;
                $qty = (float) $mat->quantity;
                $stockAfter = $stockBefore + $qty;

                $item->current_stock = $stockAfter;
                $item->save();

                StockMovement::create([
                    'item_id'        => $item->id,
                    'movement_type'  => 'return',
                    'quantity'       => $qty,
                    'unit_cost'      => $item->cost_price,
                    'total_cost'     => $qty * $item->cost_price,
                    'stock_before'   => $stockBefore,
                    'stock_after'    => $stockAfter,
                    'reference_type' => WorkOrder::class,
                    'reference_id'   => $order->id,
                    'reason'         => "إرجاع خامات بعد إلغاء أمر الشغل رقم {$order->order_number}",
                    'user_id'        => Auth::id(),
                ]);
            }

            $order->stock_deducted = false;
            $order->save();

            audit_log('stock_reverse', 'inventory', $order, "إرجاع خامات أمر الشغل الملغي رقم {$order->order_number} للمخزن");
        });
    }

    /**
     * Record purchase receipt and recalculate weighted average cost.
     */
    public function recordPurchaseIn(Item $item, float $quantity, float $unitCost, $invoice = null): StockMovement
    {
        return DB::transaction(function () use ($item, $quantity, $unitCost, $invoice) {
            $item = Item::lockForUpdate()->find($item->id);

            $stockBefore = (float) $item->current_stock;
            $oldCost = (float) $item->cost_price;
            $stockAfter = $stockBefore + $quantity;

            // Weighted average cost formula:
            // ((old_stock * old_cost) + (new_qty * new_cost)) / (old_stock + new_qty)
            $newTotalCost = ($stockBefore * $oldCost) + ($quantity * $unitCost);
            $newAverageCost = $stockAfter > 0 ? ($newTotalCost / $stockAfter) : $unitCost;

            $item->current_stock = $stockAfter;
            $item->cost_price = round($newAverageCost, 2);
            $item->save();

            $movement = StockMovement::create([
                'item_id'        => $item->id,
                'movement_type'  => 'purchase_in',
                'quantity'       => $quantity,
                'unit_cost'      => $unitCost,
                'total_cost'     => $quantity * $unitCost,
                'stock_before'   => $stockBefore,
                'stock_after'    => $stockAfter,
                'reference_type' => $invoice ? get_class($invoice) : null,
                'reference_id'   => $invoice ? $invoice->id : null,
                'reason'         => $invoice ? "فاتورة شراء رقم {$invoice->invoice_number}" : "إدخال مشتريات",
                'user_id'        => Auth::id(),
            ]);

            audit_log('purchase_in', 'inventory', $item, "إدخال مشتريات للصنف {$item->name} بكمية {$quantity} بسعر {$unitCost} ج.م ومعدل تكلفة جديد {$item->cost_price} ج.م");

            return $movement;
        });
    }

    /**
     * Record waste or damage.
     */
    public function recordWaste(Item $item, float $quantity, string $reason): StockMovement
    {
        return DB::transaction(function () use ($item, $quantity, $reason) {
            $item = Item::lockForUpdate()->find($item->id);
            $stockBefore = (float) $item->current_stock;
            $stockAfter = $stockBefore - $quantity;

            $item->current_stock = $stockAfter;
            $item->save();

            $movement = StockMovement::create([
                'item_id'        => $item->id,
                'movement_type'  => 'waste_damage',
                'quantity'       => $quantity,
                'unit_cost'      => $item->cost_price,
                'total_cost'     => $quantity * $item->cost_price,
                'stock_before'   => $stockBefore,
                'stock_after'    => $stockAfter,
                'reason'         => $reason,
                'user_id'        => Auth::id(),
            ]);

            audit_log('waste', 'inventory', $item, "تسجيل تالف/هالك للصنف {$item->name} بكمية {$quantity}: {$reason}");

            return $movement;
        });
    }

    /**
     * Record stocktake difference adjustment.
     */
    public function recordAdjustment(Item $item, float $actualQty, string $reason, $stocktake = null): StockMovement
    {
        return DB::transaction(function () use ($item, $actualQty, $reason, $stocktake) {
            $item = Item::lockForUpdate()->find($item->id);
            $stockBefore = (float) $item->current_stock;
            $diff = $actualQty - $stockBefore;

            $item->current_stock = $actualQty;
            $item->save();

            $movement = StockMovement::create([
                'item_id'        => $item->id,
                'movement_type'  => 'adjustment',
                'quantity'       => abs($diff),
                'unit_cost'      => $item->cost_price,
                'total_cost'     => abs($diff) * $item->cost_price,
                'stock_before'   => $stockBefore,
                'stock_after'    => $actualQty,
                'reference_type' => $stocktake ? get_class($stocktake) : null,
                'reference_id'   => $stocktake ? $stocktake->id : null,
                'reason'         => $reason,
                'user_id'        => Auth::id(),
            ]);

            audit_log('adjustment', 'inventory', $item, "تسوية جردية للصنف {$item->name} من {$stockBefore} إلى {$actualQty}");

            return $movement;
        });
    }
}
