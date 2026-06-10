<?php

namespace App\Services;

use App\Helpers\TagHelper;
use App\Models\Customer;
use App\Models\CustomerInsight;
use App\Models\User;
use App\Support\Constants\InsightTagType;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InsightService
{
    public function __construct(
        private readonly CustomerInsightAggregateService $insightAggregateService
    ) {
    }

    public function list(Customer $customer)
    {
        return $customer->insights()
            ->with(['recordedBy', 'tags'])
            ->latest('recorded_at')
            ->latest('id')
            ->get();
    }

    public function create(Customer $customer, array $data): CustomerInsight
    {
        return DB::transaction(function () use ($customer, $data) {
            $insight = $customer->insights()->create([
                'recorded_by' => $data['recorded_by'] ?? $this->fallbackUser()->id,
                'recorded_at' => $data['recorded_at'] ?? now(),
                'source' => $data['source'],
                'relationship_stage' => $data['relationship_stage'] ?? $customer->metric?->relationship_stage,
            ]);

            $this->syncTags($insight, $data['tags'] ?? []);
            $this->touchCustomerAggregates($customer, $insight);
            $this->recordTimeline($customer, $insight);
            $this->insightAggregateService->sync($customer);

            return $insight->load(['recordedBy', 'tags']);
        });
    }

    public function update(CustomerInsight $insight, array $data): CustomerInsight
    {
        return DB::transaction(function () use ($insight, $data) {
            $insight->update([
                'recorded_by' => $data['recorded_by'] ?? $insight->recorded_by,
                'recorded_at' => $data['recorded_at'] ?? $insight->recorded_at,
                'source' => $data['source'],
                'relationship_stage' => $data['relationship_stage'] ?? $insight->relationship_stage,
            ]);

            $this->syncTags($insight, $data['tags'] ?? []);
            $this->updateTimeline($insight);
            $this->insightAggregateService->sync($insight->customer);

            return $insight->refresh()->load(['recordedBy', 'tags']);
        });
    }

    public function delete(CustomerInsight $insight): void
    {
        DB::transaction(function () use ($insight) {
            $customer = $insight->customer;

            $insight->tags()->delete();
            $customer->timelines()
                ->where('type', 'insight')
                ->where('metadata->insight_id', $insight->id)
                ->delete();
            $insight->delete();

            $this->insightAggregateService->sync($customer);
        });
    }

    private function syncTags(CustomerInsight $insight, array $groups): void
    {
        $insight->tags()->delete();

        foreach (InsightTagType::requestMap() as $requestKey => $tagType) {
            foreach ($this->normalizeTags(Arr::wrap($groups[$requestKey] ?? [])) as $value) {
                $insight->tags()->create([
                    'tag_type' => $tagType,
                    'tag_value' => $value,
                ]);
            }
        }
    }

    private function normalizeTags(array $values): array
    {
        return collect($values)
            ->map(fn ($value) => TagHelper::normalize($value))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function touchCustomerAggregates(Customer $customer, CustomerInsight $insight): void
    {
        $metric = $customer->metric()->firstOrCreate(['customer_id' => $customer->id]);
        $metric->increment('interaction_count');
        $metric->update([
            'relationship_stage' => max(
                (int) ($metric->relationship_stage ?? 1),
                (int) ($insight->relationship_stage ?? 1)
            ),
        ]);

        $customer->processTracking()->firstOrCreate(['customer_id' => $customer->id]);
    }

    private function recordTimeline(Customer $customer, CustomerInsight $insight): void
    {
        $customer->timelines()->create([
            'user_id' => $insight->recorded_by,
            'event_at' => $insight->recorded_at,
            'type' => 'insight',
            'action' => 'Cap nhat insight khach hang',
            'details' => 'Bo sung insight tu nguon '.$insight->source.'.',
            'metadata' => [
                'insight_id' => $insight->id,
                'source' => $insight->source,
                'relationship_stage' => $insight->relationship_stage,
            ],
        ]);
    }

    private function updateTimeline(CustomerInsight $insight): void
    {
        $insight->customer->timelines()
            ->where('type', 'insight')
            ->where('metadata->insight_id', $insight->id)
            ->update([
                'user_id' => $insight->recorded_by,
                'event_at' => $insight->recorded_at,
                'details' => 'Cap nhat insight tu nguon '.$insight->source.'.',
                'metadata' => [
                    'insight_id' => $insight->id,
                    'source' => $insight->source,
                    'relationship_stage' => $insight->relationship_stage,
                ],
            ]);
    }

    private function fallbackUser(): User
    {
        return User::query()->where('role', 'cskh')->first()
            ?? User::create([
                'name' => 'Nhan vien CSKH',
                'email' => 'cskh-system@mycskh.test',
                'initials' => 'NV',
                'password' => Hash::make(Str::random(32)),
                'role' => 'cskh',
            ]);
    }
}
