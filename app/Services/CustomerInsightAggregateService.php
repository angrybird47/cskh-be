<?php

namespace App\Services;

use App\Models\Customer;

class CustomerInsightAggregateService
{
    public function sync(Customer $customer): void
    {
        $stats = $customer->insights()
            ->selectRaw('COUNT(*) as insight_count, MAX(recorded_at) as last_recorded_at')
            ->first();

        $customer->processTracking()->updateOrCreate(
            ['customer_id' => $customer->id],
            [
                'insight_update_count' => (int) ($stats?->insight_count ?? 0),
                'last_insight_update_at' => $stats?->last_recorded_at,
            ]
        );
    }
}
