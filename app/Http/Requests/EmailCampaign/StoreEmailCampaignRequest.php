<?php

namespace App\Http\Requests\EmailCampaign;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmailCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'target_rank' => $this->input('target_rank', $this->input('targetRank', 'all')),
            'rank_contents' => $this->input('rank_contents', $this->input('rankContents')),
            'send_time' => $this->input('send_time', $this->input('sendTime')),
            'is_active' => $this->input('is_active', $this->input('isActive', true)),
            'dispatch_now' => $this->input('dispatch_now', $this->input('dispatchNow', true)),
        ]);
    }

    public function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'exists:email_campaigns,id'],
            'name' => ['nullable', 'string', 'max:255'],
            'target_rank' => ['nullable', Rule::in(['all', 'silver', 'gold', 'platinum', 'diamond'])],
            'frequency' => ['nullable', Rule::in(['once', 'daily', 'weekly', 'monthly'])],
            'send_time' => ['nullable', 'date_format:H:i'],
            'channel' => ['nullable', Rule::in(['email'])],
            'subject' => ['required_without:rank_contents', 'string', 'max:255'],
            'message' => ['required_without:rank_contents', 'string', 'max:10000'],
            'rank_contents' => ['nullable', 'array', 'size:4'],
            'rank_contents.*.rank' => [
                'required_with:rank_contents',
                'distinct',
                Rule::in(['silver', 'gold', 'platinum', 'diamond']),
            ],
            'rank_contents.*.subject' => ['required_with:rank_contents', 'string', 'max:255'],
            'rank_contents.*.message' => ['required_with:rank_contents', 'string', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
            'dispatch_now' => ['nullable', 'boolean'],
        ];
    }
}
