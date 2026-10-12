<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StocktakeItem extends Model
{
    protected $fillable = [
        'stocktake_id',
        'item_id',
        'system_qty',
        'actual_qty',
        'difference_qty',
        'unit_cost',
        'total_difference_cost',
        'notes',
    ];

    protected $casts = [
        'system_qty'            => 'decimal:3',
        'actual_qty'            => 'decimal:3',
        'difference_qty'        => 'decimal:3',
        'unit_cost'             => 'decimal:2',
        'total_difference_cost' => 'decimal:2',
    ];

    public function stocktake(): BelongsTo
    {
        return $this->belongsTo(Stocktake::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
