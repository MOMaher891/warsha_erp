<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'worker_id',
        'date',
        'status', // present, absent, half_day, leave, late
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'present'  => 'حضور',
            'absent'   => 'غياب',
            'half_day' => 'نصف يوم',
            'leave'    => 'إجازة',
            'late'     => 'تأخير',
            default    => $this->status,
        };
    }
}
