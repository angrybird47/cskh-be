<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('customer_profiles', 'time_preference')) {
                $table->string('time_preference')->nullable()->after('device');
            }

            if (! Schema::hasColumn('customer_profiles', 'venue_types')) {
                $table->json('venue_types')->nullable()->after('time_preference');
            }

            if (! Schema::hasColumn('customer_profiles', 'group_size')) {
                $table->string('group_size')->nullable()->after('venue_types');
            }

            if (! Schema::hasColumn('customer_profiles', 'advance_booking')) {
                $table->string('advance_booking')->nullable()->after('group_size');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_profiles', function (Blueprint $table) {
            foreach (['advance_booking', 'group_size', 'venue_types', 'time_preference'] as $column) {
                if (Schema::hasColumn('customer_profiles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
