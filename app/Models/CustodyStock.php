<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustodyStock extends Model
{
    protected $fillable = [
        'customer_id',
        'wood_type',
        'dimensions',
        'unit',
        'received_qty',
        'used_qty',
        'returned_qty',
        'waste_qty',
        'remaining_qty',
        'notes',
    ];

    protected $casts = [
        'received_qty'  => 'decimal:3',
        'used_qty'      => 'decimal:3',
        'returned_qty'  => 'decimal:3',
        'waste_qty'     => 'decimal:3',
        'remaining_qty' => 'decimal:3',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CustodyMovement::class);
    }
}
