<?php

namespace App\Services;

use App\Helpers\TagHelper;
use App\Models\Customer;
use App\Support\Constants\CustomerPreferenceTagType;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CustomerProfileService
{
    public function __construct(
        private readonly CustomerInsightAggregateService $insightAggregateService,
        private readonly CustomerTouchpointAggregateService $touchpointAggregateService
    ) {
    }

    public function create(array $data): Customer
    {
        return DB::transaction(function () use ($data) {
            $customer = Customer::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'status' => $data['status'] ?? 'active',
            ]);

            $customer->profile()->create($data['profile'] ?? []);
            $customer->metric()->create(array_merge($this->defaultMetric(), $this->metricPayload($data)));
            $customer->processTracking()->create([]);
            $customer->outcome()->create([]);

            $this->syncPreferenceTags($customer, $data['preference_tags'] ?? []);

            return $this->loadFigmaProfile($customer);
        });
    }

    public function update(Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($customer, $data) {
            $customer->update(Arr::only($data, ['name', 'phone', 'email', 'status']));

            if (array_key_exists('profile', $data)) {
                $customer->profile()->updateOrCreate(
                    ['customer_id' => $customer->id],
                    $data['profile'] ?? []
                );
            }

            $metric = $this->metricPayload($data);

            if ($metric !== []) {
                $customer->metric()->updateOrCreate(
                    ['customer_id' => $customer->id],
                    $metric
                );
            }

            if (array_key_exists('preference_tags', $data)) {
                $this->syncPreferenceTags($customer, $data['preference_tags'] ?? []);
            }

            return $this->loadFigmaProfile($customer->refresh());
        });
    }

    public function updateTier(Customer $customer, string $tier): Customer
    {
        $metric = $customer->metric()->firstOrFail();
        $metric->timestamps = false;
        $metric->tier = $tier;
        $metric->save();

        return $this->loadFigmaProfile($customer->refresh());
    }

    public function delete(Customer $customer): void
    {
        DB::transaction(function () use ($customer) {
            $customer->profile()->delete();
            $customer->metric()->delete();
            $customer->processTracking()->delete();
            $customer->outcome()->delete();
            $customer->preferenceTags()->delete();
            $customer->timelines()->delete();
            $customer->insights()->each(function ($insight) {
                $insight->tags()->delete();
                $insight->delete();
            });
            $customer->delete();
        });
    }

    public function updateTouchpoints(Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($customer, $data) {
            $process = $this->withoutNulls($data['process'] ?? []);
            $outcome = $this->withoutNulls($data['outcome'] ?? []);

            if ($process !== []) {
                $customer->processTracking()->updateOrCreate(
                    ['customer_id' => $customer->id],
                    $process
                );
            }

            if ($outcome !== []) {
                $customer->outcome()->updateOrCreate(
                    ['customer_id' => $customer->id],
                    $outcome
                );
            }

            $this->touchpointAggregateService->sync($customer);
            $this->insightAggregateService->sync($customer);

            return $this->loadFigmaProfile($customer->refresh());
        });
    }

    public function loadFigmaProfile(Customer $customer): Customer
    {
        return $customer->load([
            'profile',
            'metric',
            'preferenceTags',
            'processTracking',
            'outcome',
            'bookings' => fn ($query) => $query->latest('booking_date')->latest('id'),
            'bookings.venue',
            'bookings.cskhActions',
            'bookings.outcome',
            'timelines' => fn ($query) => $query->latest('event_at')->latest('id'),
            'insights' => fn ($query) => $query->latest('recorded_at')->latest('id'),
            'insights.recordedBy',
            'insights.tags',
        ]);
    }

    private function syncPreferenceTags(Customer $customer, array $groups): void
    {
        $customer->preferenceTags()->delete();

        foreach (CustomerPreferenceTagType::values() as $type) {
            $values = $groups[$type] ?? [];

            foreach ($this->normalizeTagValues($values) as $value) {
                $customer->preferenceTags()->create([
                    'tag_type' => $type,
                    'tag_value' => $value,
                ]);
            }
        }
    }

    private function normalizeTagValues(array $values): array
    {
        return collect($values)
            ->map(fn ($value) => TagHelper::normalize($value))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function withoutNulls(array $data): array
    {
        return array_filter($data, fn ($value) => $value !== null);
    }

    private function metricPayload(array $data): array
    {
        return $this->withoutNulls(Arr::only($data, [
            'frequency',
            'frequency_at',
            'last_order_at',
        ]));
    }

    private function defaultMetric(): array
    {
        return [
            'order_count' => 0,
            'credit' => 0,
            'average_bill' => 0,
            'frequency' => 0,
            'tier' => 'silver',
            'relationship_stage' => 1,
            'interaction_count' => 0,
            'cancel_rate' => 0,
            'return_rate' => 0,
            'referral_count' => 0,
        ];
    }
}
