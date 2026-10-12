<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalWorkshop extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'specialty',
        'phone',
        'address',
        'opening_balance',
        'balance', // موجب: له (دائن)، سالب: عليه
        'notes',
        'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'balance'         => 'decimal:2',
        'is_active'       => 'boolean',
    ];

    public function subcontractJobs(): HasMany
    {
        return $this->hasMany(SubcontractJob::class, 'workshop_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'workshop_id');
    }
}
