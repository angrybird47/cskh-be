<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class CskhInsightResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tags = $this->whenLoaded('tags', fn () => $this->tags
            ->groupBy('tag_type')
            ->map(fn ($items) => $items->pluck('tag_value')->values()->all()), collect());

        return [
            'id' => (string) $this->id,
            'customerId' => (int) $this->customer_id,
            'timestamp' => $this->formatDateTime($this->recorded_at),
            'recordedAt' => $this->recorded_at?->toISOString(),
            'recordedBy' => $this->recordedBy?->name,
            'recordedByInitials' => $this->recordedBy?->initials,
            'source' => $this->source,
            'relationshipLevels' => array_values(array_filter([(int) $this->relationship_stage])),
            'insights' => [
                'personality' => $tags->get('personality', []),
                'interests' => $tags->get('interest', []),
                'delighters' => $tags->get('delighter', []),
                'concerns' => $tags->get('concern', []),
                'remember' => $tags->get('remember', []),
            ],
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }

    private function formatDateTime($value): ?string
    {
        return $value ? Carbon::parse($value)->format('d/m/Y H:i') : null;
    }
}
