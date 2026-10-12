<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstallationJob extends Model
{
    protected $fillable = [
        'worker_id',
        'work_order_id',
        'item_name', // e.g. تركيب سرير، تركيب غرفة نوم، تركيب باب
        'amount',
        'date',
        'status', // pending, included_in_payroll
        'payroll_id',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'date'   => 'date',
    ];

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }
}
