<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SawdustSale extends Model
{
    protected $fillable = [
        'sale_number',
        'date',
        'sawdust_buyer_id',
        'quantity',
        'unit', // bag, ton
        'unit_price',
        'total_amount',
        'is_paid',
        'cash_box_id',
        'treasury_transaction_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'date'         => 'date',
        'quantity'     => 'decimal:3',
        'unit_price'   => 'decimal:2',
        'total_amount' => 'decimal:2',
        'is_paid'      => 'boolean',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(SawdustBuyer::class, 'sawdust_buyer_id');
    }

    public function cashBox(): BelongsTo
    {
        return $this->belongsTo(CashBox::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(TreasuryTransaction::class, 'treasury_transaction_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function unitLabel(): string
    {
        return match ($this->unit) {
            'bag'   => 'شيكارة',
            'ton'   => 'طن',
            default => $this->unit,
        };
    }
}
