<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstallmentPlan extends Model
{
    protected $fillable = [
        'work_order_id',
        'customer_id',
        'total_amount',
        'installments_count',
        'first_due_date',
        'interval_months',
        'status', // active, completed, defaulted
        'notes',
    ];

    protected $casts = [
        'total_amount'   => 'decimal:2',
        'first_due_date' => 'date',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }
}
