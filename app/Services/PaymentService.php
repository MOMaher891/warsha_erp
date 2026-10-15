<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\WorkOrder;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\ExternalWorkshop;
use App\Models\CashBox;
use App\Models\Installment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class PaymentService
{
    protected TreasuryService $treasuryService;

    public function __construct(TreasuryService $treasuryService)
    {
        $this->treasuryService = $treasuryService;
    }

    /**
     * Record a customer payment (deposit, remainder, or general balance payment).
     */
    public function recordCustomerPayment(
        ?WorkOrder $order,
        ?Customer $customer,
        float $amount,
        string $paymentType,
        CashBox $cashBox,
        string $paymentMethod = 'cash',
        ?string $paymentDate = null,
        ?string $notes = null,
        ?Installment $installment = null
    ): Payment {
        return DB::transaction(function () use (
            $order,
            $customer,
            $amount,
            $paymentType,
            $cashBox,
            $paymentMethod,
            $paymentDate,
            $notes,
            $installment
        ) {
            $paymentDate = $paymentDate ? Carbon::parse($paymentDate)->toDateString() : Carbon::today()->toDateString();
            $count = Payment::whereDate('created_at', Carbon::today())->count() + 1;
            $payNumber = 'PAY-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            // Record income in treasury
            $customerName = $customer ? $customer->name : ($order ? "أمر شغل {$order->order_number} (عميل نقدي)" : 'عميل نقدي');
            $desc = "تحصيل من العميل {$customerName} - " . match($paymentType) {
                'order_deposit'   => "عربون أمر شغل " . ($order ? $order->order_number : ''),
                'order_remainder' => "دفعة أمر شغل " . ($order ? $order->order_number : ''),
                'installment'     => "سداد قسط " . ($installment ? "#{$installment->installment_number}" : ''),
                default           => "تحصيل دفعة",
            };

            $trx = $this->treasuryService->recordIncome(
                $cashBox,
                $amount,
                $paymentType,
                $order ? $order->id : ($customer ? $customer->id : null),
                $desc,
                $paymentDate
            );

            // Create Payment record
            $payment = Payment::create([
                'payment_number'          => $payNumber,
                'work_order_id'           => $order?->id,
                'customer_id'             => $customer?->id,
                'installment_id'          => $installment?->id,
                'payment_type'            => $paymentType,
                'amount'                  => $amount,
                'payment_date'            => $paymentDate,
                'payment_method'          => $paymentMethod,
                'cash_box_id'             => $cashBox->id,
                'treasury_transaction_id' => $trx->id,
                'notes'                   => $notes,
                'created_by'              => Auth::id(),
            ]);

            // Update Customer running balance (reducing "عليه" balance)
            if ($customer) {
                $customer->decrement('balance', $amount);
            }

            // Update WorkOrder if linked
            if ($order) {
                $order->paid_amount = (float) $order->paid_amount + $amount;
                $order->remaining_amount = max(0, (float) $order->final_amount - (float) $order->paid_amount);
                
                if ($order->remaining_amount <= 0) {
                    $order->payment_status = 'paid';
                } elseif ($order->paid_amount > 0) {
                    $order->payment_status = 'partial';
                } else {
                    $order->payment_status = 'unpaid';
                }
                $order->save();
            }

            // Update Installment if linked
            if ($installment) {
                $installment->paid_amount = (float) $installment->paid_amount + $amount;
                $installment->remaining_amount = max(0, (float) $installment->amount - (float) $installment->paid_amount);
                if ($installment->remaining_amount <= 0) {
                    $installment->status = 'paid';
                    $installment->paid_date = $paymentDate;
                } else {
                    $installment->status = 'partial';
                }
                $installment->save();
            }

            audit_log('payment', 'customers', $payment, "تسجيل دفعة من العميل {$customerName} بقيمة {$amount} ج.م في صندوق {$cashBox->name}");

            return $payment;
        });
    }

    /**
     * Record payment to a supplier.
     */
    public function recordSupplierPayment(
        Supplier $supplier,
        float $amount,
        CashBox $cashBox,
        string $paymentMethod = 'cash',
        ?string $paymentDate = null,
        ?string $notes = null
    ): Payment {
        return DB::transaction(function () use ($supplier, $amount, $cashBox, $paymentMethod, $paymentDate, $notes) {
            $paymentDate = $paymentDate ? Carbon::parse($paymentDate)->toDateString() : Carbon::today()->toDateString();
            $count = Payment::whereDate('created_at', Carbon::today())->count() + 1;
            $payNumber = 'PAY-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $desc = "سداد دفعة للمورد {$supplier->name}";

            $trx = $this->treasuryService->recordExpense(
                $cashBox,
                $amount,
                'supplier_payment',
                $supplier->id,
                $desc,
                $paymentDate
            );

            $payment = Payment::create([
                'payment_number'          => $payNumber,
                'supplier_id'             => $supplier->id,
                'payment_type'            => 'supplier_payment',
                'amount'                  => $amount,
                'payment_date'            => $paymentDate,
                'payment_method'          => $paymentMethod,
                'cash_box_id'             => $cashBox->id,
                'treasury_transaction_id' => $trx->id,
                'notes'                   => $notes,
                'created_by'              => Auth::id(),
            ]);

            // Reduce supplier balance (what we owe him)
            $supplier->decrement('balance', $amount);

            audit_log('supplier_payment', 'suppliers', $payment, "سداد دفعة للمورد {$supplier->name} بقيمة {$amount} ج.م من صندوق {$cashBox->name}");

            return $payment;
        });
    }

    /**
     * Record payment to an external workshop.
     */
    public function recordWorkshopPayment(
        ExternalWorkshop $workshop,
        float $amount,
        CashBox $cashBox,
        string $paymentMethod = 'cash',
        ?string $paymentDate = null,
        ?string $notes = null
    ): Payment {
        return DB::transaction(function () use ($workshop, $amount, $cashBox, $paymentMethod, $paymentDate, $notes) {
            $paymentDate = $paymentDate ? Carbon::parse($paymentDate)->toDateString() : Carbon::today()->toDateString();
            $count = Payment::whereDate('created_at', Carbon::today())->count() + 1;
            $payNumber = 'PAY-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $desc = "سداد مستحقات للورشة الخارجية {$workshop->name}";

            $trx = $this->treasuryService->recordExpense(
                $cashBox,
                $amount,
                'workshop_payment',
                $workshop->id,
                $desc,
                $paymentDate
            );

            $payment = Payment::create([
                'payment_number'          => $payNumber,
                'workshop_id'             => $workshop->id,
                'payment_type'            => 'workshop_payment',
                'amount'                  => $amount,
                'payment_date'            => $paymentDate,
                'payment_method'          => $paymentMethod,
                'cash_box_id'             => $cashBox->id,
                'treasury_transaction_id' => $trx->id,
                'notes'                   => $notes,
                'created_by'              => Auth::id(),
            ]);

            $workshop->decrement('balance', $amount);

            audit_log('workshop_payment', 'external_workshops', $payment, "سداد للورشة الخارجية {$workshop->name} بقيمة {$amount} ج.م من صندوق {$cashBox->name}");

            return $payment;
        });
    }
}
