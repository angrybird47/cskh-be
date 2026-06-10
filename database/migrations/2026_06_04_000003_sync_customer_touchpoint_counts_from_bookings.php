<?php

use App\Models\Customer;
use App\Services\CustomerInsightAggregateService;
use App\Services\CustomerTouchpointAggregateService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $touchpoints = app(CustomerTouchpointAggregateService::class);
        $insights = app(CustomerInsightAggregateService::class);

        Customer::query()
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($customers) use ($touchpoints, $insights) {
                foreach ($customers as $customer) {
                    $touchpoints->sync($customer);
                    $insights->sync($customer);
                }
            });
    }

    public function down(): void
    {
        // One-way data sync. Previous manual aggregate values cannot be restored safely.
    }
};
