<?php

namespace App\Services;

use App\Models\Worker;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\Attendance;
use App\Models\Advance;
use App\Models\Deduction;
use App\Models\Bonus;
use App\Models\InstallationJob;
use App\Models\CashBox;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PayrollService
{
    protected TreasuryService $treasuryService;

    public function __construct(TreasuryService $treasuryService)
    {
        $this->treasuryService = $treasuryService;
    }

    /**
     * Calculate draft payroll for a date range and period type.
     */
    public function generatePayroll(string $periodType, string $startDate, string $endDate, ?string $notes = null): Payroll
    {
        return DB::transaction(function () use ($periodType, $startDate, $endDate, $notes) {
            $count = Payroll::whereDate('created_at', Carbon::today())->count() + 1;
            $payrollNumber = 'PAYR-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $payroll = Payroll::create([
                'payroll_number' => $payrollNumber,
                'period_type'    => $periodType,
                'start_date'     => $startDate,
                'end_date'       => $endDate,
                'total_amount'   => 0,
                'status'         => 'draft',
                'notes'          => $notes,
                'created_by'     => Auth::id(),
            ]);

            $workers = Worker::where('is_active', true)
                ->where('pay_type', $periodType)
                ->get();

            $grandTotal = 0;

            foreach ($workers as $worker) {
                // 1. Attendance calculation
                $attendances = Attendance::where('worker_id', $worker->id)
                    ->whereBetween('date', [$startDate, $endDate])
                    ->get();

                $presentDays = $attendances->where('status', 'present')->count();
                $halfDays = $attendances->where('status', 'half_day')->count();
                $absentDays = $attendances->where('status', 'absent')->count();

                // 2. Base rate pay
                $rate = (float) $worker->rate;
                $ratePay = 0;
                $absenceDeducted = 0;

                if ($worker->pay_type === 'daily') {
                    $effectiveDays = $presentDays + ($halfDays * 0.5);
                    $ratePay = round($effectiveDays * $rate, 2);
                } elseif ($worker->pay_type === 'piece') {
                    // العمال بالقطعة: يُحسب أجرهم بالكامل من الأعمال والتركيبات المنفذة
                    $ratePay = 0;
                    $absenceDeducted = 0;
                } else {
                    // Weekly or monthly base pay
                    $ratePay = $rate;
                    // Deduct proportional absence
                    $daysInPeriod = Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1;
                    if ($daysInPeriod > 0 && $absentDays > 0) {
                        $dailyEquivalent = $rate / $daysInPeriod;
                        $absenceDeducted = round($absentDays * $dailyEquivalent, 2);
                        $ratePay -= $absenceDeducted;
                    }
                }

                // 3. Piece-rate installations
                $installations = InstallationJob::where('worker_id', $worker->id)
                    ->where('status', 'pending')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->sum('amount');

                // 4. Bonuses
                $bonuses = Bonus::where('worker_id', $worker->id)
                    ->whereNull('payroll_id')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->sum('amount');

                // 5. Advances (سلف)
                $advances = Advance::where('worker_id', $worker->id)
                    ->where('status', 'pending')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->sum('amount');

                // 6. Deductions
                $deductions = Deduction::where('worker_id', $worker->id)
                    ->whereNull('payroll_id')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->sum('amount');

                // Net formula:
                // ratePay + installations + bonuses - advances - deductions
                $netPayable = max(0, $ratePay + $installations + $bonuses - $advances - $deductions);

                PayrollItem::create([
                    'payroll_id'          => $payroll->id,
                    'worker_id'           => $worker->id,
                    'base_rate'           => $rate,
                    'days_worked'         => $presentDays,
                    'half_days'           => $halfDays,
                    'rate_pay'            => $ratePay,
                    'installations_total' => $installations,
                    'bonuses_total'       => $bonuses,
                    'advances_deducted'   => $advances,
                    'deductions_total'    => $deductions,
                    'absence_deducted'    => $absenceDeducted,
                    'net_payable'         => $netPayable,
                ]);

                $grandTotal += $netPayable;
            }

            $payroll->total_amount = $grandTotal;
            $payroll->save();

            audit_log('generate_payroll', 'workers', $payroll, "إعداد مسير رواتب مبدئي رقم {$payroll->payroll_number} بقيمة إجمالية {$grandTotal} ج.م");

            return $payroll;
        });
    }

    /**
     * Approve and pay payroll from a treasury cash box.
     */
    public function approveAndPay(Payroll $payroll, CashBox $cashBox): Payroll
    {
        return DB::transaction(function () use ($payroll, $cashBox) {
            $total = (float) $payroll->total_amount;
            $today = Carbon::today()->toDateString();

            // Record treasury expense
            $trx = $this->treasuryService->recordExpense(
                $cashBox,
                $total,
                'payroll',
                $payroll->id,
                "صرف مسير رواتب رقم {$payroll->payroll_number} للفترة من {$payroll->start_date} إلى {$payroll->end_date}",
                $today
            );

            // Mark advances, bonuses, deductions, and installations as settled
            $workerIds = $payroll->items()->pluck('worker_id');

            Advance::whereIn('worker_id', $workerIds)
                ->where('status', 'pending')
                ->whereBetween('date', [$payroll->start_date, $payroll->end_date])
                ->update(['status' => 'deducted', 'payroll_id' => $payroll->id]);

            Bonus::whereIn('worker_id', $workerIds)
                ->whereNull('payroll_id')
                ->whereBetween('date', [$payroll->start_date, $payroll->end_date])
                ->update(['payroll_id' => $payroll->id]);

            Deduction::whereIn('worker_id', $workerIds)
                ->whereNull('payroll_id')
                ->whereBetween('date', [$payroll->start_date, $payroll->end_date])
                ->update(['payroll_id' => $payroll->id]);

            InstallationJob::whereIn('worker_id', $workerIds)
                ->where('status', 'pending')
                ->whereBetween('date', [$payroll->start_date, $payroll->end_date])
                ->update(['status' => 'included_in_payroll', 'payroll_id' => $payroll->id]);

            $payroll->status = 'paid';
            $payroll->paid_date = $today;
            $payroll->cash_box_id = $cashBox->id;
            $payroll->treasury_transaction_id = $trx->id;
            $payroll->save();

            audit_log('pay_payroll', 'workers', $payroll, "صرف مسير الرواتب رقم {$payroll->payroll_number} بقيمة {$total} ج.م من صندوق {$cashBox->name}");

            return $payroll;
        });
    }
}
