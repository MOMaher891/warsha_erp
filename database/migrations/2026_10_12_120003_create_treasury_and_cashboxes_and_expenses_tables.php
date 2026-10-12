<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_boxes', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // الخزينة الرئيسية، الخزينة الفرعية، حساب البنك، محفظة إلكترونية
            $table->enum('type', ['cash_drawer', 'bank_account', 'wallet'])->default('cash_drawer');
            $table->decimal('balance', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // كهرباء، مياه، مواصلات، أكل، بنزين، صيانة، إيجار، عمولة، متفرقات
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('treasury_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number')->unique(); // TRX-2026-0001
            $table->foreignId('cash_box_id')->constrained('cash_boxes')->restrictOnDelete();
            $table->enum('type', ['income', 'expense', 'transfer_in', 'transfer_out']);
            $table->decimal('amount', 14, 2);
            $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->string('source_type')->nullable(); // order_payment, installment, expense, payroll, sawdust, subcontract, supplier_payment, opening, transfer
            $table->unsignedBigInteger('source_id')->nullable();
            $table->text('description')->nullable();
            $table->date('transaction_date');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'transaction_date']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_number')->unique(); // EXP-2026-0001
            $table->foreignId('category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->foreignId('cash_box_id')->constrained('cash_boxes')->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('date');
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->foreignId('treasury_transaction_id')->nullable()->constrained('treasury_transactions')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('date');
        });

        Schema::create('daily_closings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_box_id')->constrained('cash_boxes')->restrictOnDelete();
            $table->date('closing_date');
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->decimal('total_income', 14, 2)->default(0);
            $table->decimal('total_expense', 14, 2)->default(0);
            $table->decimal('expected_balance', 14, 2)->default(0);
            $table->decimal('actual_balance', 14, 2)->default(0);
            $table->decimal('difference', 14, 2)->default(0); // actual - expected
            $table->enum('status', ['closed', 'reopened'])->default('closed');
            $table->text('notes')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['cash_box_id', 'closing_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_closings');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('treasury_transactions');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('cash_boxes');
    }
};
