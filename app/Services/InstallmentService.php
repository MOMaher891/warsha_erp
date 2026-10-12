<?php

namespace App\Services;

use App\Models\WorkOrder;
use App\Models\InstallmentPlan;
use App\Models\Installment;
use App\Models\CashBox;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InstallmentService
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Create an installment plan for an order.
     */
    public function createPlan(
        WorkOrder $order,
        int $installmentsCount,
        string $firstDueDate,
        int $intervalMonths = 1,
        ?array $customAmounts = null,
        ?string $notes = null
    ): InstallmentPlan {
        return DB::transaction(function () use ($order, $installmentsCount, $firstDueDate, $intervalMonths, $customAmounts, $notes) {
            // Delete existing active plan if replacing
            if ($order->installmentPlan) {
                $order->installmentPlan->installments()->delete();
                $order->installmentPlan->delete();
            }

            $totalAmount = (float) $order->remaining_amount;

            $plan = InstallmentPlan::create([
                'work_order_id'      => $order->id,
                'customer_id'        => $order->customer_id,
                'total_amount'       => $totalAmount,
                'installments_count' => $installmentsCount,
                'first_due_date'     => $firstDueDate,
                'interval_months'    => $intervalMonths,
                'status'             => 'active',
                'notes'              => $notes,
            ]);

            $firstDate = Carbon::parse($firstDueDate);
            $equalAmount = round($totalAmount / $installmentsCount, 2);
            $runningTotal = 0;

            for ($i = 1; $i <= $installmentsCount; $i++) {
                $dueDate = (clone $firstDate)->addMonths(($i - 1) * $intervalMonths);
                
                if ($customAmounts && isset($customAmounts[$i - 1])) {
                    $amount = (float) $customAmounts[$i - 1];
                } elseif ($i === $installmentsCount) {
                    // Last installment absorbs rounding difference
                    $amount = round($totalAmount - $runningTotal, 2);
                } else {
                    $amount = $equalAmount;
                }
                $runningTotal += $amount;

                Installment::create([
                    'installment_plan_id' => $plan->id,
                    'work_order_id'       => $order->id,
                    'customer_id'         => $order->customer_id,
                    'installment_number'  => $i,
                    'due_date'            => $dueDate->toDateString(),
                    'amount'              => $amount,
                    'paid_amount'         => 0,
                    'remaining_amount'    => $amount,
                    'status'              => 'unpaid',
                ]);
            }

            audit_log('create_plan', 'installments', $plan, "إنشاء جدول أقساط بعدد {$installmentsCount} قسط لأمر الشغل رقم {$order->order_number}");

            return $plan;
        });
    }

    /**
     * Pay an installment.
     */
    public function payInstallment(
        Installment $installment,
        float $amount,
        CashBox $cashBox,
        string $paymentMethod = 'cash',
        ?string $paymentDate = null,
        ?string $notes = null
    ): Payment {
        $order = $installment->workOrder;
        $customer = $installment->customer;

        $payment = $this->paymentService->recordCustomerPayment(
            $order,
            $customer,
            $amount,
            'installment',
            $cashBox,
            $paymentMethod,
            $paymentDate,
            $notes,
            $installment
        );

        // Check if all installments in plan are paid
        $plan = $installment->plan;
        if ($plan && $plan->installments()->where('status', '!=', 'paid')->count() === 0) {
            $plan->status = 'completed';
            $plan->save();
        }

        return $payment;
    }

    /**
     * Check and mark overdue installments.
     */
    public function refreshOverdueStatuses(): int
    {
        return Installment::whereIn('status', ['unpaid', 'partial'])
            ->where('due_date', '<', Carbon::today()->toDateString())
            ->update(['status' => 'overdue']);
    }

    /**
     * Generate WhatsApp reminder message link.
     */
    public function getWhatsAppReminderLink(Installment $installment): ?string
    {
        $phone = $installment->customer->whatsappPhone();
        if (!$phone) {
            return null;
        }

        // Clean phone number (strip spaces, symbols, ensure country code)
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($cleanPhone, '01')) {
            $cleanPhone = '2' . $cleanPhone; // Egypt country code
        }

        $businessName = setting('business_name', 'معرض وورشة الأثاث');
        $msg = "السلام عليكم ورحمة الله وبركاته،\n"
             . "نود تذكير سيادتكم بحلول موعد قسط أمر الشغل رقم {$installment->workOrder->order_number} بمبلغ "
             . format_money($installment->remaining_amount) . " المستحق بتاريخ " . format_date($installment->due_date) . ".\n"
             . "شكراً لتعاملكم مع {$businessName}.";

        return "https://api.whatsapp.com/send?phone={$cleanPhone}&text=" . urlencode($msg);
    }
}
