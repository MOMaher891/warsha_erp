<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubcontractJob extends Model
{
    protected $fillable = [
        'job_number',
        'workshop_id',
        'work_order_id',
        'service_description',
        'cost_amount',
        'date',
        'status', // pending, completed
        'notes',
        'created_by',
    ];

    protected $casts = [
        'cost_amount' => 'decimal:2',
        'date'        => 'date',
    ];

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(ExternalWorkshop::class, 'workshop_id');
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class, 'work_order_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
