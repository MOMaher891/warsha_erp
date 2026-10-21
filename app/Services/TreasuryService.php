<?php

namespace App\Services;

use App\Models\CashBox;
use App\Models\TreasuryTransaction;
use App\Models\DailyClosing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TreasuryService
{
    /**
     * Record income into a cash box.
     */
    public function recordIncome(
        CashBox $cashBox,
        float $amount,
        string $sourceType,
        ?int $sourceId,
        string $description,
        ?string $date = null,
        ?int $categoryId = null
    ): TreasuryTransaction {
        return DB::transaction(function () use ($cashBox, $amount, $sourceType, $sourceId, $description, $date, $categoryId) {
            $date = $date ? Carbon::parse($date)->toDateString() : Carbon::today()->toDateString();
            
            // Generate sequence number
            $count = TreasuryTransaction::whereDate('created_at', Carbon::today())->count() + 1;
            $trxNumber = 'TRX-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $trx = TreasuryTransaction::create([
                'transaction_number'  => $trxNumber,
                'cash_box_id'         => $cashBox->id,
                'type'                => 'income',
                'amount'              => $amount,
                'expense_category_id' => $categoryId,
                'source_type'         => $sourceType,
                'source_id'           => $sourceId,
                'description'         => $description,
                'transaction_date'    => $date,
                'user_id'             => Auth::id(),
            ]);

            $cashBox->increment('balance', $amount);

            audit_log('income', 'treasury', $trx, "قبض نقدية بقيمة {$amount} ج.م في صندوق {$cashBox->name}");

            return $trx;
        });
    }

    /**
     * Record an expense from a cash box.
     */
    public function recordExpense(
        CashBox $cashBox,
        float $amount,
        string $sourceType,
        ?int $sourceId,
        string $description,
        ?string $date = null,
        ?int $categoryId = null
    ): TreasuryTransaction {
        return DB::transaction(function () use ($cashBox, $amount, $sourceType, $sourceId, $description, $date, $categoryId) {
            $date = $date ? Carbon::parse($date)->toDateString() : Carbon::today()->toDateString();
            
            $count = TreasuryTransaction::whereDate('created_at', Carbon::today())->count() + 1;
            $trxNumber = 'TRX-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $trx = TreasuryTransaction::create([
                'transaction_number'  => $trxNumber,
                'cash_box_id'         => $cashBox->id,
                'type'                => 'expense',
                'amount'              => $amount,
                'expense_category_id' => $categoryId,
                'source_type'         => $sourceType,
                'source_id'           => $sourceId,
                'description'         => $description,
                'transaction_date'    => $date,
                'user_id'             => Auth::id(),
            ]);

            $cashBox->decrement('balance', $amount);

            audit_log('expense', 'treasury', $trx, "صرف نقدية بقيمة {$amount} ج.م من صندوق {$cashBox->name}");

            return $trx;
        });
    }

    /**
     * Transfer money between two cash boxes.
     */
    public function transfer(CashBox $fromBox, CashBox $toBox, float $amount, ?string $notes = null): array
    {
        return DB::transaction(function () use ($fromBox, $toBox, $amount, $notes) {
            $date = Carbon::today()->toDateString();
            $count = TreasuryTransaction::whereDate('created_at', Carbon::today())->count() + 1;
            
            $outTrx = TreasuryTransaction::create([
                'transaction_number' => 'TRX-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT) . '-OUT',
                'cash_box_id'        => $fromBox->id,
                'type'               => 'transfer_out',
                'amount'             => $amount,
                'source_type'        => 'transfer',
                'source_id'          => $toBox->id,
                'description'        => "تحويل نقدية إلى {$toBox->name} " . ($notes ? "({$notes})" : ""),
                'transaction_date'   => $date,
                'user_id'            => Auth::id(),
            ]);

            $inTrx = TreasuryTransaction::create([
                'transaction_number' => 'TRX-' . date('Ymd') . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT) . '-IN',
                'cash_box_id'        => $toBox->id,
                'type'               => 'transfer_in',
                'amount'             => $amount,
                'source_type'        => 'transfer',
                'source_id'          => $fromBox->id,
                'description'        => "استلام تحويل من {$fromBox->name} " . ($notes ? "({$notes})" : ""),
                'transaction_date'   => $date,
                'user_id'            => Auth::id(),
            ]);

            $fromBox->decrement('balance', $amount);
            $toBox->increment('balance', $amount);

            audit_log('transfer', 'treasury', null, "تحويل مبلغ {$amount} ج.م من {$fromBox->name} إلى {$toBox->name}");

            return [$outTrx, $inTrx];
        });
    }

    /**
     * Close day for a cash box.
     */
    public function closeDay(CashBox $cashBox, string $date, float $actualBalance, ?string $notes = null): DailyClosing
    {
        return DB::transaction(function () use ($cashBox, $date, $actualBalance, $notes) {
            $parsedDate = Carbon::parse($date)->toDateString();
            
            // Calculate day income and expenses
            $income = (float) TreasuryTransaction::where('cash_box_id', $cashBox->id)
                ->where('transaction_date', $parsedDate)
                ->whereIn('type', ['income', 'transfer_in'])
                ->sum('amount');

            $expense = (float) TreasuryTransaction::where('cash_box_id', $cashBox->id)
                ->where('transaction_date', $parsedDate)
                ->whereIn('type', ['expense', 'transfer_out'])
                ->sum('amount');

            $expected = (float) $cashBox->balance;
            $diff = $actualBalance - $expected;

            $closing = DailyClosing::updateOrCreate(
                ['cash_box_id' => $cashBox->id, 'closing_date' => $parsedDate],
                [
                    'opening_balance'  => $expected - $income + $expense,
                    'total_income'     => $income,
                    'total_expense'    => $expense,
                    'expected_balance' => $expected,
                    'actual_balance'   => $actualBalance,
                    'difference'       => $diff,
                    'status'           => 'closed',
                    'notes'            => $notes,
                    'closed_by'        => Auth::id(),
                ]
            );

            audit_log('close_day', 'treasury', $closing, "إقفال يومية الصندوق {$cashBox->name} لتاريخ {$parsedDate} بفارق {$diff} ج.م");

            return $closing;
        });
    }

    /**
     * Adjust the balance of a cash box.
     */
    public function adjustBalance(CashBox $cashBox, float $newBalance, ?string $reason = null): ?TreasuryTransaction
    {
        return DB::transaction(function () use ($cashBox, $newBalance, $reason) {
            $oldBalance = (float) $cashBox->balance;
            $diff = round($newBalance - $oldBalance, 2);

            if (abs($diff) < 0.001) {
                return null;
            }

            $date = Carbon::today()->toDateString();
            $count = TreasuryTransaction::whereDate('created_at', Carbon::today())->count() + 1;
            $trxNumber = 'TRX-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
            $reasonText = $reason ? trim($reason) : 'تسوية وتعديل رصيد';

            if ($diff > 0) {
                $trx = TreasuryTransaction::create([
                    'transaction_number' => $trxNumber,
                    'cash_box_id'        => $cashBox->id,
                    'type'               => 'income',
                    'amount'             => $diff,
                    'source_type'        => 'adjustment',
                    'source_id'          => $cashBox->id,
                    'description'        => "تسوية رصيد ({$reasonText}) - زيادة رصيد بمقدار " . number_format($diff, 2) . " ج.م",
                    'transaction_date'   => $date,
                    'user_id'            => Auth::id(),
                ]);
            } else {
                $absDiff = abs($diff);
                $trx = TreasuryTransaction::create([
                    'transaction_number' => $trxNumber,
                    'cash_box_id'        => $cashBox->id,
                    'type'               => 'expense',
                    'amount'             => $absDiff,
                    'source_type'        => 'adjustment',
                    'source_id'          => $cashBox->id,
                    'description'        => "تسوية رصيد ({$reasonText}) - خصم/تسوية بمقدار " . number_format($absDiff, 2) . " ج.م",
                    'transaction_date'   => $date,
                    'user_id'            => Auth::id(),
                ]);
            }

            $cashBox->update(['balance' => $newBalance]);

            audit_log('adjust_balance', 'treasury', $cashBox, "تسوية رصيد صندوق [{$cashBox->name}] من " . number_format($oldBalance, 2) . " إلى " . number_format($newBalance, 2) . " ج.م ({$reasonText})");

            return $trx;
        });
    }
}

