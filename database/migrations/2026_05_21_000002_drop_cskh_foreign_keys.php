<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->foreignKeys() as $table => $constraints) {
            foreach ($constraints as $constraint) {
                if ($this->foreignKeyExists($table, $constraint)) {
                    DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$constraint}`");
                }
            }
        }
    }

    public function down(): void
    {
        //
    }

    private function foreignKeys(): array
    {
        return [
            'booking_cskh_actions' => ['booking_cskh_actions_booking_id_foreign'],
            'booking_outcomes' => ['booking_outcomes_booking_id_foreign'],
            'bookings' => [
                'bookings_customer_id_foreign',
                'bookings_venue_id_foreign',
            ],
            'customer_insight_tags' => ['customer_insight_tags_insight_id_foreign'],
            'customer_insights' => [
                'customer_insights_customer_id_foreign',
                'customer_insights_recorded_by_foreign',
            ],
            'customer_metrics' => ['customer_metrics_customer_id_foreign'],
            'customer_outcomes' => ['customer_outcomes_customer_id_foreign'],
            'customer_preference_tags' => ['customer_preference_tags_customer_id_foreign'],
            'customer_process_trackings' => ['customer_process_trackings_customer_id_foreign'],
            'customer_profiles' => ['customer_profiles_customer_id_foreign'],
            'customer_timelines' => [
                'customer_timelines_customer_id_foreign',
                'customer_timelines_user_id_foreign',
            ],
            'tier_configs' => ['tier_configs_created_by_foreign'],
        ];
    }

    private function foreignKeyExists(string $table, string $constraint): bool
    {
        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $constraint)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();
    }
};
