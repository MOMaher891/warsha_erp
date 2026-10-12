<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. الموردون
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // SUP-0001
            $table->string('name')->index();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0); // موجب: له (دائن)، سالب: عليه
            $table->decimal('balance', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. فواتير المشتريات
        Schema::create('purchase_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique(); // PUR-2026-0001
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->date('invoice_date');
            $table->decimal('total_amount', 14, 2);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->decimal('remaining_amount', 14, 2)->default(0);
            $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_invoice_id')->constrained('purchase_invoices')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 2);
            $table->decimal('total_cost', 14, 2);
            $table->timestamps();
        });

        // 3. الورش الخارجية (مقاولات باطن)
        Schema::create('external_workshops', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // WKS-0001
            $table->string('name')->index();
            $table->string('specialty')->nullable(); // خراطة، دهانات أستر، تنجيد، ليزر...
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0); // موجب: له (دائن)، سالب: عليه
            $table->decimal('balance', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 4. مهام مقاولة الباطن للورش الخارجية
        Schema::create('subcontract_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('job_number')->unique(); // SCJ-2026-0001
            $table->foreignId('workshop_id')->constrained('external_workshops')->restrictOnDelete();
            $table->unsignedBigInteger('work_order_id')->nullable(); // اختياري ربطه بأمر شغل عميل
            $table->string('service_description'); // مثلا: دهان لاكيه 5 أبواب، حفر أويمة لسرير
            $table->decimal('cost_amount', 14, 2); // استحقاق الورشة (مصروف علينا)
            $table->date('date');
            $table->enum('status', ['pending', 'completed'])->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('work_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subcontract_jobs');
        Schema::dropIfExists('external_workshops');
        Schema::dropIfExists('purchase_invoice_items');
        Schema::dropIfExists('purchase_invoices');
        Schema::dropIfExists('suppliers');
    }
};
