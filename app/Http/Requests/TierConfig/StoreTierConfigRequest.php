<?php

namespace App\Http\Requests\TierConfig;

use Illuminate\Foundation\Http\FormRequest;

class StoreTierConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'average_bill_weight' => $this->input('average_bill_weight', $this->input('averageBillWeight')),
            'order_count_weight' => $this->input('order_count_weight', $this->input('orderCountWeight')),
            'lifetime_weight' => $this->input('lifetime_weight', $this->input('lifetimeWeight')),
            'recency_weight' => $this->input('recency_weight', $this->input('recencyWeight')),
            'silver_threshold' => $this->input('silver_threshold', $this->input('silverThreshold')),
            'gold_threshold' => $this->input('gold_threshold', $this->input('goldThreshold')),
            'platinum_threshold' => $this->input('platinum_threshold', $this->input('platinumThreshold')),
            'diamond_threshold' => $this->input('diamond_threshold', $this->input('diamondThreshold')),
        ]);
    }

    public function rules(): array
    {
        return [
            'average_bill_weight' => ['required', 'numeric', 'min:0'],
            'order_count_weight' => ['required', 'integer', 'min:0'],
            'lifetime_weight' => ['required', 'integer', 'min:0'],
            'recency_weight' => ['required', 'integer', 'min:0'],
            'silver_threshold' => ['required', 'integer', 'min:0'],
            'gold_threshold' => ['required', 'integer', 'min:0'],
            'platinum_threshold' => ['required', 'integer', 'min:0'],
            'diamond_threshold' => ['required', 'integer', 'min:0'],
        ];
    }
}
