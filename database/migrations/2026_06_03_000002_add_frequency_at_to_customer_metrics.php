<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('customer_metrics', 'frequency_at')) {
            DB::statement('ALTER TABLE `customer_metrics` ADD `frequency_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER `frequency`');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('customer_metrics', 'frequency_at')) {
            DB::statement('ALTER TABLE `customer_metrics` DROP COLUMN `frequency_at`');
        }
    }
};
