<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_number',
        'order_type', // individual, company, subcontract
        'customer_id',
        'order_date',
        'expected_delivery_date',
        'delivered_at',
        'status', // new, in_progress, ready, delivered, cancelled
        'total_amount',
        'discount_amount',
        'final_amount',
        'paid_amount',
        'remaining_amount',
        'payment_status', // unpaid, partial, paid
        'stock_deducted',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'order_date'             => 'date',
        'expected_delivery_date' => 'date',
        'delivered_at'           => 'datetime',
        'total_amount'           => 'decimal:2',
        'discount_amount'        => 'decimal:2',
        'final_amount'           => 'decimal:2',
        'paid_amount'            => 'decimal:2',
        'remaining_amount'       => 'decimal:2',
        'stock_deducted'         => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(WorkOrderItem::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(WorkOrderMaterial::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function installmentPlan()
    {
        return $this->hasOne(InstallmentPlan::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function subcontractJobs(): HasMany
    {
        return $this->hasMany(SubcontractJob::class);
    }

    public function installationJobs(): HasMany
    {
        return $this->hasMany(InstallationJob::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'new'         => 'جديد',
            'in_progress' => 'قيد التنفيذ',
            'ready'       => 'جاهز للتسليم',
            'delivered'   => 'تم التسليم',
            'cancelled'   => 'ملغي',
            default       => $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'new'         => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
            'in_progress' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
            'ready'       => 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
            'delivered'   => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400',
            'cancelled'   => 'bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-400',
            default       => 'bg-slate-100 text-slate-800',
        };
    }

    public function typeLabel(): string
    {
        return match ($this->order_type) {
            'individual'  => 'عميل فردي (مواد ومصنعية)',
            'company'     => 'شركة (أمانة خشب + مصنعية)',
            'subcontract' => 'ورشة خارجية (مقاول باطن)',
            default       => $this->order_type,
        };
    }
}
