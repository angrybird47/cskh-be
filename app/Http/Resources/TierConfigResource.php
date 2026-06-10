<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TierConfigResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'averageBillWeight' => (float) $this->average_bill_weight,
            'orderCountWeight' => (int) $this->order_count_weight,
            'lifetimeWeight' => (int) $this->lifetime_weight,
            'recencyWeight' => (int) $this->recency_weight,
            'silverThreshold' => (int) $this->silver_threshold,
            'goldThreshold' => (int) $this->gold_threshold,
            'platinumThreshold' => (int) $this->platinum_threshold,
            'diamondThreshold' => (int) $this->diamond_threshold,
            'isActive' => (bool) $this->is_active,
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }
}
