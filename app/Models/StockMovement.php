<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'item_id',
        'movement_type', // purchase_in, issue_to_order, waste_damage, adjustment, return, transfer
        'quantity',
        'unit_cost',
        'total_cost',
        'stock_before',
        'stock_after',
        'reference_type',
        'reference_id',
        'reason',
        'user_id',
    ];

    protected $casts = [
        'quantity'     => 'decimal:3',
        'unit_cost'    => 'decimal:2',
        'total_cost'   => 'decimal:2',
        'stock_before' => 'decimal:3',
        'stock_after'  => 'decimal:3',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->movement_type) {
            'purchase_in'    => 'شراء وإدخال مخزن',
            'issue_to_order' => 'صرف لأمر شغل',
            'waste_damage'   => 'هالك وتالف',
            'adjustment'     => 'تسوية جرد',
            'return'         => 'مرتجع',
            'transfer'       => 'تحويل مخزني',
            default          => $this->movement_type,
        };
    }
}
