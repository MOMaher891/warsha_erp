<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'type', // individual, company
        'address',
        'opening_balance',
        'balance',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'balance'         => 'decimal:2',
        'is_active'       => 'boolean',
    ];

    public function phones(): HasMany
    {
        return $this->hasMany(CustomerPhone::class);
    }

    public function priceLists(): HasMany
    {
        return $this->hasMany(CustomerPriceList::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function custodyStocks(): HasMany
    {
        return $this->hasMany(CustodyStock::class);
    }

    public function primaryPhone(): ?string
    {
        return $this->phones->first()?->phone;
    }

    public function whatsappPhone(): ?string
    {
        $wa = $this->phones->where('is_whatsapp', true)->first();
        return $wa ? $wa->phone : $this->primaryPhone();
    }
}
