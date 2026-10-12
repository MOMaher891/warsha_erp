<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // CUST-0001
            $table->string('name')->index();
            $table->enum('type', ['individual', 'company', 'workshop'])->default('individual');
            $table->string('address')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0); // موجب: عليه (مدين)، سالب: له (دائن)
            $table->decimal('balance', 14, 2)->default(0); // الرصيد الحالي (موجب: عليه، سالب: له)
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer_phones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('phone');
            $table->string('label')->default('موبايل'); // موبايل، واتساب، أرضي، مسؤول الشركة
            $table->boolean('is_whatsapp')->default(false);
            $table->timestamps();
        });

        Schema::create('customer_price_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('service_item_name'); // e.g. باب، شباك، مطبخ، غرفة نوم
            $table->decimal('unit_price', 14, 2);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['customer_id', 'service_item_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_price_lists');
        Schema::dropIfExists('customer_phones');
        Schema::dropIfExists('customers');
    }
};
