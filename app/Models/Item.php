<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'category_id',
        'type', // raw_material, finished_product, accessory
        'unit_id',
        'cost_price',
        'sale_price',
        'current_stock',
        'min_stock_alert',
        'barcode',
        'image_path',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'cost_price'      => 'decimal:2',
        'sale_price'      => 'decimal:2',
        'current_stock'   => 'decimal:3',
        'min_stock_alert' => 'decimal:3',
        'is_active'       => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'category_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowStock(): bool
    {
        return $this->min_stock_alert > 0 && $this->current_stock <= $this->min_stock_alert;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRawMaterials($query)
    {
        return $query->where('type', 'raw_material');
    }

    public function scopeFinishedProducts($query)
    {
        return $query->where('type', 'finished_product');
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('current_stock', '<=', 'min_stock_alert')
                     ->where('min_stock_alert', '>', 0);
    }
}
