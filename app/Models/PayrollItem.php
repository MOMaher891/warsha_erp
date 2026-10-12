<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItem extends Model
{
    protected $fillable = [
        'payroll_id',
        'worker_id',
        'base_rate',
        'days_worked',
        'half_days',
        'rate_pay',
        'installations_total',
        'bonuses_total',
        'advances_deducted',
        'deductions_total',
        'absence_deducted',
        'net_payable',
        'notes',
    ];

    protected $casts = [
        'base_rate'           => 'decimal:2',
        'days_worked'         => 'decimal:2',
        'half_days'           => 'decimal:2',
        'rate_pay'            => 'decimal:2',
        'installations_total' => 'decimal:2',
        'bonuses_total'       => 'decimal:2',
        'advances_deducted'   => 'decimal:2',
        'deductions_total'    => 'decimal:2',
        'absence_deducted'    => 'decimal:2',
        'net_payable'         => 'decimal:2',
    ];

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }
}
