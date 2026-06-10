<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('customers')
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($customers) {
                foreach ($customers as $customer) {
                    $stats = DB::table('customer_insights')
                        ->where('customer_id', $customer->id)
                        ->selectRaw('COUNT(*) as insight_count, MAX(recorded_at) as last_recorded_at')
                        ->first();

                    $payload = [
                        'insight_update_count' => (int) ($stats?->insight_count ?? 0),
                        'last_insight_update_at' => $stats?->last_recorded_at,
                        'updated_at' => now(),
                    ];

                    $updated = DB::table('customer_process_trackings')
                        ->where('customer_id', $customer->id)
                        ->update($payload);

                    if ($updated === 0) {
                        DB::table('customer_process_trackings')->insert($payload + [
                            'customer_id' => $customer->id,
                            'confirmation_count' => 0,
                            'personalization_count' => 0,
                            'experience_check_count' => 0,
                            'nurturing_count' => 0,
                            'created_at' => now(),
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // One-way data sync. Previous stale aggregate values cannot be restored safely.
    }
};
