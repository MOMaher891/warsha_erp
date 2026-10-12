<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SawdustBuyer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'balance', // موجب: عليه (مدين)
        'notes',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    public function sales(): HasMany
    {
        return $this->hasMany(SawdustSale::class);
    }
}
