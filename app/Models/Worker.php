<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Worker extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'national_id',
        'pay_type', // daily, weekly, monthly
        'rate',
        'hire_date',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'rate'      => 'decimal:2',
        'hire_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function advances(): HasMany
    {
        return $this->hasMany(Advance::class);
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(Deduction::class);
    }

    public function bonuses(): HasMany
    {
        return $this->hasMany(Bonus::class);
    }

    public function installationJobs(): HasMany
    {
        return $this->hasMany(InstallationJob::class);
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function payTypeLabel(): string
    {
        return match ($this->pay_type) {
            'daily'   => 'يومية',
            'weekly'  => 'أسبوعي',
            'monthly' => 'شهري',
            'piece'   => 'بالقطعة',
            default   => $this->pay_type,
        };
    }
}
