<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustodyMovement extends Model
{
    protected $fillable = [
        'custody_stock_id',
        'movement_type', // receive, issue_to_order, return_to_company, waste
        'quantity',
        'work_order_id',
        'notes',
        'user_id',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
    ];

    public function custodyStock(): BelongsTo
    {
        return $this->belongsTo(CustodyStock::class);
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
