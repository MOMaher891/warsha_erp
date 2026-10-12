<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyClosing extends Model
{
    protected $fillable = [
        'cash_box_id',
        'closing_date',
        'opening_balance',
        'total_income',
        'total_expense',
        'expected_balance',
        'actual_balance',
        'difference',
        'status', // closed, reopened
        'notes',
        'closed_by',
    ];

    protected $casts = [
        'closing_date'     => 'date',
        'opening_balance'  => 'decimal:2',
        'total_income'     => 'decimal:2',
        'total_expense'    => 'decimal:2',
        'expected_balance' => 'decimal:2',
        'actual_balance'   => 'decimal:2',
        'difference'       => 'decimal:2',
    ];

    public function cashBox(): BelongsTo
    {
        return $this->belongsTo(CashBox::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
