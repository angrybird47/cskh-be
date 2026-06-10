<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE `customer_metrics` MODIFY `frequency_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP');
        DB::statement('ALTER TABLE `customer_metrics` MODIFY `last_order_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `customer_metrics` MODIFY `frequency_at` TIMESTAMP NULL DEFAULT NULL');
        DB::statement('ALTER TABLE `customer_metrics` MODIFY `last_order_at` TIMESTAMP NULL DEFAULT NULL');
    }
};
