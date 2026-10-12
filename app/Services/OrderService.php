<?php

namespace App\Services;

use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Models\WorkOrderMaterial;
use App\Models\OrderStatusHistory;
use App\Models\Customer;
use App\Models\CashBox;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Exception;

class OrderService
{
    protected StockService $stockService;
    protected CustodyService $custodyService;
    protected PaymentService $paymentService;

    public function __construct(
        StockService $stockService,
        CustodyService $custodyService,
        PaymentService $paymentService
    ) {
        $this->stockService = $stockService;
        $this->custodyService = $custodyService;
        $this->paymentService = $paymentService;
    }

    /**
     * Create a new work order.
     */
    public function createOrder(array $orderData, array $itemsData, array $materialsData = []): WorkOrder
    {
        return DB::transaction(function () use ($orderData, $itemsData, $materialsData) {
            $prefix = setting('order_number_prefix', 'ORD');
            $year = date('Y');
            $count = WorkOrder::whereYear('created_at', $year)->count() + 1;
            $orderNumber = "{$prefix}-{$year}-" . str_pad($count, 4, '0', STR_PAD_LEFT);

            // Calculate totals
            $totalAmount = 0;
            foreach ($itemsData as $item) {
                $qty = (float) ($item['quantity'] ?? 1);
                $price = (float) ($item['unit_price'] ?? 0);
                $totalAmount += ($qty * $price);
            }

            $discount = (float) ($orderData['discount_amount'] ?? 0);
            $finalAmount = max(0, $totalAmount - $discount);

            $order = WorkOrder::create([
                'order_number'           => $orderNumber,
                'order_type'             => $orderData['order_type'] ?? 'individual',
                'customer_id'            => $orderData['customer_id'] ?? null,
                'order_date'             => $orderData['order_date'] ?? Carbon::today()->toDateString(),
                'expected_delivery_date' => $orderData['expected_delivery_date'] ?? null,
                'status'                 => 'new',
                'total_amount'           => $totalAmount,
                'discount_amount'        => $discount,
                'final_amount'           => $finalAmount,
                'paid_amount'            => 0,
                'remaining_amount'       => $finalAmount,
                'payment_status'         => 'unpaid',
                'stock_deducted'         => false,
                'notes'                  => $orderData['notes'] ?? null,
                'created_by'             => Auth::id(),
            ]);

            // Save items
            foreach ($itemsData as $item) {
                $qty = (float) ($item['quantity'] ?? 1);
                $price = (float) ($item['unit_price'] ?? 0);
                WorkOrderItem::create([
                    'work_order_id' => $order->id,
                    'item_name'     => $item['item_name'],
                    'quantity'      => $qty,
                    'unit_price'    => $price,
                    'total_price'   => $qty * $price,
                    'notes'         => $item['notes'] ?? null,
                ]);
            }

            // Save materials
            foreach ($materialsData as $mat) {
                $qty = (float) ($mat['quantity'] ?? 0);
                $cost = (float) ($mat['unit_cost'] ?? 0);
                WorkOrderMaterial::create([
                    'work_order_id'    => $order->id,
                    'source'           => $mat['source'] ?? 'our_stock',
                    'item_id'          => $mat['item_id'] ?? null,
                    'custody_stock_id' => $mat['custody_stock_id'] ?? null,
                    'material_name'    => $mat['material_name'],
                    'quantity'         => $qty,
                    'unit_cost'        => $cost,
                    'total_cost'       => $qty * $cost,
                ]);
            }

            // Status history
            OrderStatusHistory::create([
                'work_order_id' => $order->id,
                'from_status'   => null,
                'to_status'     => 'new',
                'notes'         => 'إنشاء أمر الشغل',
                'user_id'       => Auth::id(),
            ]);

            // Update customer balance if customer linked
            if ($order->customer_id) {
                Customer::where('id', $order->customer_id)->increment('balance', $finalAmount);
            }

            audit_log('create', 'orders', $order, "إنشاء أمر شغل رقم {$order->order_number} بإجمالي {$finalAmount} ج.م");

            return $order;
        });
    }

    /**
     * Update order status with business rules and stock management.
     */
    public function updateStatus(
        WorkOrder $order,
        string $newStatus,
        ?string $notes = null,
        bool $allowUnpaidDelivery = false
    ): WorkOrder {
        return DB::transaction(function () use ($order, $newStatus, $notes, $allowUnpaidDelivery) {
            $oldStatus = $order->status;

            if ($oldStatus === $newStatus) {
                return $order;
            }

            // Rule: cannot deliver unpaid-in-full without owner-approved override
            if ($newStatus === 'delivered' && $order->remaining_amount > 0 && !$allowUnpaidDelivery) {
                throw new Exception("لا يمكن تسليم أمر الشغل لوجود متبقي غير مسدد (" . format_money($order->remaining_amount) . ") إلا بموافقة المالك.");
            }

            // Move to in_progress -> Deduct stock
            if ($newStatus === 'in_progress') {
                if ($order->order_type === 'individual') {
                    $this->stockService->deductForWorkOrder($order);
                } elseif ($order->order_type === 'company') {
                    $this->custodyService->deductForWorkOrder($order);
                }
            }

            // Move to cancelled -> Reverse stock and customer balance
            if ($newStatus === 'cancelled') {
                if ($order->stock_deducted) {
                    $this->stockService->reverseForWorkOrder($order);
                }
                if ($order->customer_id) {
                    // Reverse the unpaid remaining balance from customer account
                    $order->customer->decrement('balance', $order->remaining_amount);
                }
            }

            if ($newStatus === 'delivered') {
                $order->delivered_at = Carbon::now();
            }

            $order->status = $newStatus;
            $order->save();

            OrderStatusHistory::create([
                'work_order_id' => $order->id,
                'from_status'   => $oldStatus,
                'to_status'     => $newStatus,
                'notes'         => $notes,
                'user_id'       => Auth::id(),
            ]);

            audit_log('status_change', 'orders', $order, "تغيير حالة أمر الشغل {$order->order_number} من {$oldStatus} إلى {$newStatus}");

            return $order;
        });
    }

    /**
     * Direct showroom sale of ready-made products (POS-style screen).
     */
    public function quickShowroomSale(
        ?Customer $customer,
        array $items,
        float $paidAmount,
        CashBox $cashBox,
        string $paymentMethod = 'cash',
        float $discount = 0,
        ?string $notes = null
    ): WorkOrder {
        return DB::transaction(function () use ($customer, $items, $paidAmount, $cashBox, $paymentMethod, $discount, $notes) {
            // Prepare materials and items
            $orderItems = [];
            $materials = [];

            foreach ($items as $item) {
                $orderItems[] = [
                    'item_name'  => $item['name'],
                    'quantity'   => $item['quantity'],
                    'unit_price' => $item['price'],
                ];
                // Direct showroom stock deduction
                $materials[] = [
                    'source'        => 'our_stock',
                    'item_id'       => $item['id'],
                    'material_name' => $item['name'],
                    'quantity'      => $item['quantity'],
                    'unit_cost'     => $item['cost'] ?? 0,
                ];
            }

            $order = $this->createOrder([
                'order_type'             => 'individual',
                'customer_id'            => $customer?->id,
                'order_date'             => Carbon::today()->toDateString(),
                'expected_delivery_date' => Carbon::today()->toDateString(),
                'discount_amount'        => $discount,
                'notes'                  => "بيع فوري من المعرض" . ($notes ? " - {$notes}" : ""),
            ], $orderItems, $materials);

            // Deduct stock immediately
            $this->stockService->deductForWorkOrder($order);

            // If payment made, record it
            if ($paidAmount > 0 && $customer) {
                $this->paymentService->recordCustomerPayment(
                    $order,
                    $customer,
                    $paidAmount,
                    'order_deposit',
                    $cashBox,
                    $paymentMethod,
                    Carbon::today()->toDateString(),
                    "سداد بيع فوري من المعرض"
                );
            }

            // Immediately mark delivered
            $this->updateStatus($order, 'delivered', 'تسليم فوري لمعرض الأثاث', true);

            return $order;
        });
    }
}
