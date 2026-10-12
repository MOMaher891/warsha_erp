<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE customers MODIFY COLUMN type ENUM('individual', 'company', 'workshop') DEFAULT 'individual'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE customers MODIFY COLUMN type ENUM('individual', 'company') DEFAULT 'individual'");
        }
    }
};
