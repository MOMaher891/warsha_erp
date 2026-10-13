<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. العمال
        Schema::create('workers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('phone')->nullable();
            $table->string('national_id')->nullable();
            $table->enum('pay_type', ['daily', 'weekly', 'monthly', 'piece'])->default('daily');
            $table->decimal('rate', 14, 2); // معدل الأجر (اليومية، أو الراتب الأسبوعي، أو الراتب الشهري)
            $table->date('hire_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. الحضور والغياب اليومي
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained('workers')->cascadeOnDelete();
            $table->date('date');
            $table->enum('status', [
                'present',   // حضور كامل
                'absent',    // غياب
                'half_day',  // نصف يوم
                'leave',     // إجازة
                'late'       // تأخير
            ])->default('present');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['worker_id', 'date']);
        });

        // 3. مسيرات الرواتب
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->string('payroll_number')->unique(); // PAYR-2026-0001
            $table->enum('period_type', ['daily', 'weekly', 'monthly', 'piece'])->default('weekly');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->enum('status', ['draft', 'approved', 'paid'])->default('draft');
            $table->date('paid_date')->nullable();
            $table->foreignId('cash_box_id')->nullable()->constrained('cash_boxes')->nullOnDelete();
            $table->foreignId('treasury_transaction_id')->nullable()->constrained('treasury_transactions')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 4. السلف
        Schema::create('advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained('workers')->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('date');
            $table->enum('status', ['pending', 'deducted'])->default('pending');
            $table->foreignId('payroll_id')->nullable()->constrained('payrolls')->nullOnDelete();
            $table->foreignId('cash_box_id')->nullable()->constrained('cash_boxes')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 5. الاستقطاعات والجزاءات
        Schema::create('deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained('workers')->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('date');
            $table->string('reason');
            $table->foreignId('payroll_id')->nullable()->constrained('payrolls')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 6. المكافآت والحوافز
        Schema::create('bonuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained('workers')->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('date');
            $table->string('reason');
            $table->foreignId('payroll_id')->nullable()->constrained('payrolls')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 7. أعمال التركيب بالقطعة
        Schema::create('installation_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained('workers')->cascadeOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->string('item_name'); // تركيب سرير، تركيب غرفة سفرة، تركيب باب...
            $table->decimal('amount', 14, 2);
            $table->date('date');
            $table->enum('status', ['pending', 'included_in_payroll'])->default('pending');
            $table->foreignId('payroll_id')->nullable()->constrained('payrolls')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 8. بنود مسير الرواتب لكل عامل
        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained('payrolls')->cascadeOnDelete();
            $table->foreignId('worker_id')->constrained('workers')->cascadeOnDelete();
            $table->decimal('base_rate', 14, 2);
            $table->decimal('days_worked', 5, 2)->default(0);
            $table->decimal('half_days', 5, 2)->default(0);
            $table->decimal('rate_pay', 14, 2)->default(0);
            $table->decimal('installations_total', 14, 2)->default(0);
            $table->decimal('bonuses_total', 14, 2)->default(0);
            $table->decimal('advances_deducted', 14, 2)->default(0);
            $table->decimal('deductions_total', 14, 2)->default(0);
            $table->decimal('absence_deducted', 14, 2)->default(0);
            $table->decimal('net_payable', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 9. مشتري النشارة
        Schema::create('sawdust_buyers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('phone')->nullable();
            $table->decimal('balance', 14, 2)->default(0); // موجب: عليه (مدين)
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 10. مبيعات النشارة
        Schema::create('sawdust_sales', function (Blueprint $table) {
            $table->id();
            $table->string('sale_number')->unique(); // SAW-2026-0001
            $table->date('date');
            $table->foreignId('sawdust_buyer_id')->constrained('sawdust_buyers')->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->enum('unit', ['bag', 'ton'])->default('bag'); // شيكارة، طن
            $table->decimal('unit_price', 14, 2);
            $table->decimal('total_amount', 14, 2);
            $table->boolean('is_paid')->default(true); // كاش أم آجل
            $table->foreignId('cash_box_id')->nullable()->constrained('cash_boxes')->nullOnDelete();
            $table->foreignId('treasury_transaction_id')->nullable()->constrained('treasury_transactions')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sawdust_sales');
        Schema::dropIfExists('sawdust_buyers');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('installation_jobs');
        Schema::dropIfExists('bonuses');
        Schema::dropIfExists('deductions');
        Schema::dropIfExists('advances');
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('workers');
    }
};
