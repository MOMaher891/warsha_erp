<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. أوامر الشغل
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique(); // ORD-2026-0001
            $table->enum('order_type', [
                'individual',   // فردي: خامات من مخزننا، سعر شامل خامات ومصنعية
                'company',      // شركة: خشب أمانة من الشركة، مصنعية فقط من جدول الأسعار
                'subcontract'   // ورشة خارجية: تكلفة خدمة مسندة لورشة باطن
            ])->default('individual');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->date('order_date');
            $table->date('expected_delivery_date')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->enum('status', [
                'new',          // جديد
                'in_progress',  // قيد التنفيذ (تم خصم المواد)
                'ready',        // جاهز للتسليم
                'delivered',    // تم التسليم
                'cancelled'     // ملغي (يتم إرجاع المواد)
            ])->default('new');
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('final_amount', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->decimal('remaining_amount', 14, 2)->default(0);
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->boolean('stock_deducted')->default(false); // هل تم خصم المواد من المخزن
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'order_date']);
            $table->index('customer_id');
        });

        // 2. بنود أمر الشغل (المنتجات المصنعة أو المباعة)
        Schema::create('work_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->string('item_name'); // باب شقة قشرة زان، غرفة نوم ماستر، دولاب 3 دلفة...
            $table->decimal('quantity', 14, 3)->default(1);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('total_price', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. المواد والخامات المستخدمة في أمر الشغل
        Schema::create('work_order_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->enum('source', ['our_stock', 'custody'])->default('our_stock');
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->foreignId('custody_stock_id')->nullable()->constrained('custody_stocks')->nullOnDelete();
            $table->string('material_name');
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->timestamps();
        });

        // 4. سجل حالات أمر الشغل
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 5. مرفقات أمر الشغل (صور التصاميم والمقاسات)
        Schema::create('order_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_type')->nullable();
            $table->timestamps();
        });

        // 6. خطط الأقساط
        Schema::create('installment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->decimal('total_amount', 14, 2);
            $table->integer('installments_count');
            $table->date('first_due_date');
            $table->integer('interval_months')->default(1);
            $table->enum('status', ['active', 'completed', 'defaulted'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 7. الأقساط الفردية
        Schema::create('installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installment_plan_id')->constrained('installment_plans')->cascadeOnDelete();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->integer('installment_number');
            $table->date('due_date');
            $table->decimal('amount', 14, 2);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->decimal('remaining_amount', 14, 2)->default(0);
            $table->enum('status', ['unpaid', 'partial', 'paid', 'overdue'])->default('unpaid');
            $table->date('paid_date')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_date']);
        });

        // 8. المدفوعات والتحصيلات
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number')->unique(); // PAY-2026-0001
            $table->foreignId('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('workshop_id')->nullable()->constrained('external_workshops')->nullOnDelete();
            $table->foreignId('installment_id')->nullable()->constrained('installments')->nullOnDelete();
            $table->enum('payment_type', [
                'order_deposit',      // عربون أمر شغل
                'order_remainder',    // باقي دفعة أمر شغل
                'installment',        // قسط مستحق
                'customer_opening',   // تسوية رصيد عميل
                'supplier_payment',   // سداد مورد
                'workshop_payment',   // سداد ورشة خارجية
                'refund'              // استرجاع
            ])->default('order_deposit');
            $table->decimal('amount', 14, 2);
            $table->date('payment_date');
            $table->enum('payment_method', ['cash', 'bank_transfer', 'wallet', 'cheque'])->default('cash');
            $table->foreignId('cash_box_id')->constrained('cash_boxes')->restrictOnDelete();
            $table->foreignId('treasury_transaction_id')->nullable()->constrained('treasury_transactions')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['payment_type', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('installments');
        Schema::dropIfExists('installment_plans');
        Schema::dropIfExists('order_attachments');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('work_order_materials');
        Schema::dropIfExists('work_order_items');
        Schema::dropIfExists('work_orders');
    }
};
