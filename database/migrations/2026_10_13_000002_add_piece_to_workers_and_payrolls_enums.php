<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE workers MODIFY COLUMN pay_type ENUM('daily', 'weekly', 'monthly', 'piece') DEFAULT 'daily'");
            DB::statement("ALTER TABLE payrolls MODIFY COLUMN period_type ENUM('daily', 'weekly', 'monthly', 'piece') DEFAULT 'weekly'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE workers MODIFY COLUMN pay_type ENUM('daily', 'weekly', 'monthly') DEFAULT 'daily'");
            DB::statement("ALTER TABLE payrolls MODIFY COLUMN period_type ENUM('daily', 'weekly', 'monthly') DEFAULT 'weekly'");
        }
    }
};
