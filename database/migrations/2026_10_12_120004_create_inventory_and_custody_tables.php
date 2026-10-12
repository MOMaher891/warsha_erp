<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // أخشاب، دهانات، مسامير ولوازم، إكسسوارات، منتجات معرض
            $table->enum('type', ['raw_material', 'finished_product', 'accessory'])->default('raw_material');
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // لوح، متر مربع، متر طولي، قطعة، كجم، لتر، علبة
            $table->string('symbol')->nullable(); // م²، كجم، ق
            $table->timestamps();
        });

        Schema::create('unit_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('to_unit_id')->constrained('units')->cascadeOnDelete();
            $table->decimal('multiplier', 12, 4); // 1 لوح = 2.976 م²
            $table->timestamps();

            $table->unique(['from_unit_id', 'to_unit_id']);
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // ITM-0001
            $table->string('name')->index();
            $table->foreignId('category_id')->constrained('item_categories')->restrictOnDelete();
            $table->enum('type', ['raw_material', 'finished_product', 'accessory'])->default('raw_material');
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('cost_price', 14, 2)->default(0); // التكلفة بالمتوسط المرجح
            $table->decimal('sale_price', 14, 2)->default(0); // سعر البيع (للمنتجات الجاهزة)
            $table->decimal('current_stock', 14, 3)->default(0);
            $table->decimal('min_stock_alert', 14, 3)->default(0);
            $table->string('barcode')->nullable()->index();
            $table->string('image_path')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->enum('movement_type', [
                'purchase_in',      // إضافة مشتريات
                'issue_to_order',   // صرف لأمر شغل
                'waste_damage',     // هالك وتالف
                'adjustment',       // تسوية جرد
                'return',           // مرتجع
                'transfer'          // نقل
            ]);
            $table->decimal('quantity', 14, 3); // موجب دائماً، نوع الحركة يحدد الإضافة أو الخصم
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->decimal('stock_before', 14, 3)->default(0);
            $table->decimal('stock_after', 14, 3)->default(0);
            $table->string('reference_type')->nullable(); // App\Models\WorkOrder, App\Models\PurchaseInvoice, App\Models\Stocktake
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['item_id', 'movement_type']);
            $table->index(['reference_type', 'reference_id']);
        });

        // مخزون أمانات خشب الشركات المنفصل تماماً
        Schema::create('custody_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete(); // الشركة المودعة للأمانة
            $table->string('wood_type'); // نوع الخشب (زان، إم دي إف، موسكي، كونتر...)
            $table->string('dimensions')->nullable(); // المقاس / السمك
            $table->string('unit')->default('لوح');
            $table->decimal('received_qty', 14, 3)->default(0); // وارد
            $table->decimal('used_qty', 14, 3)->default(0);     // مستخدم في أوامر الشغل
            $table->decimal('returned_qty', 14, 3)->default(0); // مرتجع للشركة
            $table->decimal('waste_qty', 14, 3)->default(0);    // هالك
            $table->decimal('remaining_qty', 14, 3)->default(0);// رصيد الأمانة المتبقي
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'wood_type']);
        });

        Schema::create('custody_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custody_stock_id')->constrained('custody_stocks')->cascadeOnDelete();
            $table->enum('movement_type', [
                'receive',            // استلام أمانة خشب من الشركة
                'issue_to_order',     // صرف لأمر شغل للشركة
                'return_to_company',  // إرجاع خشب متبقي للشركة
                'waste'               // هالك
            ]);
            $table->decimal('quantity', 14, 3);
            $table->unsignedBigInteger('work_order_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['custody_stock_id', 'movement_type']);
        });

        Schema::create('stocktakes', function (Blueprint $table) {
            $table->id();
            $table->string('stocktake_number')->unique(); // STK-2026-0001
            $table->date('date');
            $table->enum('status', ['draft', 'approved'])->default('draft');
            $table->decimal('total_difference_cost', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stocktake_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stocktake_id')->constrained('stocktakes')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('system_qty', 14, 3);
            $table->decimal('actual_qty', 14, 3);
            $table->decimal('difference_qty', 14, 3); // actual - system
            $table->decimal('unit_cost', 14, 2);
            $table->decimal('total_difference_cost', 14, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocktake_items');
        Schema::dropIfExists('stocktakes');
        Schema::dropIfExists('custody_movements');
        Schema::dropIfExists('custody_stocks');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('items');
        Schema::dropIfExists('unit_conversions');
        Schema::dropIfExists('units');
        Schema::dropIfExists('item_categories');
    }
};
