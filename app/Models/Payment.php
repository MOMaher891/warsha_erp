<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'payment_number',
        'work_order_id',
        'customer_id',
        'supplier_id',
        'workshop_id',
        'installment_id',
        'payment_type', // order_deposit, order_remainder, installment, customer_opening, supplier_payment, workshop_payment, refund
        'amount',
        'payment_date',
        'payment_method', // cash, bank_transfer, wallet, cheque
        'cash_box_id',
        'treasury_transaction_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(ExternalWorkshop::class);
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(Installment::class);
    }

    public function cashBox(): BelongsTo
    {
        return $this->belongsTo(CashBox::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(TreasuryTransaction::class, 'treasury_transaction_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return match ($this->payment_type) {
            'order_deposit'    => 'عربون أمر شغل',
            'order_remainder'  => 'باقي حساب أمر شغل',
            'installment'      => 'سداد قسط',
            'customer_opening' => 'دفعة حساب عميل',
            'supplier_payment' => 'سداد مورد',
            'workshop_payment' => 'سداد ورشة خارجية',
            'refund'           => 'استرجاع مالي',
            default            => $this->payment_type,
        };
    }

    public function methodLabel(): string
    {
        return match ($this->payment_method) {
            'cash'          => 'نقدي (كاش)',
            'bank_transfer' => 'تحويل بنكي',
            'wallet'        => 'محفظة إلكترونية (فودافون كاش / إنستاباي)',
            'cheque'        => 'شيك',
            default         => $this->payment_method,
        };
    }
}
