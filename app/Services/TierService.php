<?php

namespace App\Services;

use App\Models\TierConfig;
use Illuminate\Support\Facades\DB;

class TierService
{
    public function activeConfig(): TierConfig
    {
        $config = TierConfig::query()
            ->where('is_active', true)
            ->latest('id')
            ->first();

        return $config ?? $this->store($this->defaultConfig());
    }

    public function store(array $data): TierConfig
    {
        return DB::transaction(function () use ($data) {
            TierConfig::query()->update(['is_active' => false]);

            return TierConfig::create([
                'average_bill_weight' => $data['average_bill_weight'],
                'order_count_weight' => $data['order_count_weight'],
                'lifetime_weight' => $data['lifetime_weight'],
                'recency_weight' => $data['recency_weight'],
                'silver_threshold' => $data['silver_threshold'],
                'gold_threshold' => $data['gold_threshold'],
                'platinum_threshold' => $data['platinum_threshold'],
                'diamond_threshold' => $data['diamond_threshold'],
                'is_active' => true,
                'created_by' => null,
            ]);
        });
    }

    public function recalculateAll(): int
    {
        return 0;
    }

    private function defaultConfig(): array
    {
        return [
            'average_bill_weight' => 0.001,
            'order_count_weight' => 50,
            'lifetime_weight' => 100,
            'recency_weight' => 20,
            'silver_threshold' => 500,
            'gold_threshold' => 1500,
            'platinum_threshold' => 3000,
            'diamond_threshold' => 4500,
        ];
    }
}
