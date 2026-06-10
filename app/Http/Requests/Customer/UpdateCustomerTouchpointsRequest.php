<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCustomerTouchpointsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'process' => $this->normalizeProcess($this->input('process', [])),
            'outcome' => $this->normalizeOutcome($this->input('outcome', [])),
        ]);
    }

    public function rules(): array
    {
        return [
            'process' => ['nullable', 'array'],
            'process.confirmation_count' => ['nullable', 'integer', 'min:0'],
            'process.last_confirmation_at' => ['nullable', 'date'],
            'process.personalization_count' => ['nullable', 'integer', 'min:0'],
            'process.last_personalization_at' => ['nullable', 'date'],
            'process.experience_check_count' => ['nullable', 'integer', 'min:0'],
            'process.last_experience_check_at' => ['nullable', 'date'],
            'process.nurturing_count' => ['nullable', 'integer', 'min:0'],
            'process.last_nurturing_at' => ['nullable', 'date'],
            'process.insight_update_count' => ['nullable', 'integer', 'min:0'],
            'process.last_insight_update_at' => ['nullable', 'date'],
            'outcome' => ['nullable', 'array'],
            'outcome.chat_response_count' => ['nullable', 'integer', 'min:0'],
            'outcome.last_chat_response_at' => ['nullable', 'date'],
            'outcome.rebooking_count' => ['nullable', 'integer', 'min:0'],
            'outcome.last_rebooking_at' => ['nullable', 'date'],
            'outcome.positive_feedback_count' => ['nullable', 'integer', 'min:0'],
            'outcome.last_positive_feedback_at' => ['nullable', 'date'],
            'outcome.proactive_contact_count' => ['nullable', 'integer', 'min:0'],
            'outcome.last_proactive_contact_at' => ['nullable', 'date'],
            'outcome.return_usage_count' => ['nullable', 'integer', 'min:0'],
            'outcome.last_return_usage_at' => ['nullable', 'date'],
            'outcome.referral_count' => ['nullable', 'integer', 'min:0'],
            'outcome.last_referral_at' => ['nullable', 'date'],
        ];
    }

    private function normalizeProcess(array $process): array
    {
        return [
            'confirmation_count' => $process['confirmation_count'] ?? $process['confirmationCount'] ?? null,
            'last_confirmation_at' => $process['last_confirmation_at'] ?? $process['lastConfirmation'] ?? null,
            'personalization_count' => $process['personalization_count'] ?? $process['personalizationCount'] ?? null,
            'last_personalization_at' => $process['last_personalization_at'] ?? $process['lastPersonalization'] ?? null,
            'experience_check_count' => $process['experience_check_count'] ?? $process['experienceCheckCount'] ?? null,
            'last_experience_check_at' => $process['last_experience_check_at'] ?? $process['lastExperienceCheck'] ?? null,
            'nurturing_count' => $process['nurturing_count'] ?? $process['nurturingCount'] ?? null,
            'last_nurturing_at' => $process['last_nurturing_at'] ?? $process['lastNurturing'] ?? null,
            'insight_update_count' => $process['insight_update_count'] ?? $process['insightUpdateCount'] ?? null,
            'last_insight_update_at' => $process['last_insight_update_at'] ?? $process['lastInsightUpdate'] ?? null,
        ];
    }

    private function normalizeOutcome(array $outcome): array
    {
        return [
            'chat_response_count' => $outcome['chat_response_count'] ?? $outcome['chatResponseCount'] ?? null,
            'last_chat_response_at' => $outcome['last_chat_response_at'] ?? $outcome['lastChatResponse'] ?? null,
            'rebooking_count' => $outcome['rebooking_count'] ?? $outcome['rebookingCount'] ?? null,
            'last_rebooking_at' => $outcome['last_rebooking_at'] ?? $outcome['lastRebooking'] ?? null,
            'positive_feedback_count' => $outcome['positive_feedback_count'] ?? $outcome['positiveFeedbackCount'] ?? null,
            'last_positive_feedback_at' => $outcome['last_positive_feedback_at'] ?? $outcome['lastPositiveFeedback'] ?? null,
            'proactive_contact_count' => $outcome['proactive_contact_count'] ?? $outcome['proactiveContactCount'] ?? null,
            'last_proactive_contact_at' => $outcome['last_proactive_contact_at'] ?? $outcome['lastProactiveContact'] ?? null,
            'return_usage_count' => $outcome['return_usage_count'] ?? $outcome['returnUsageCount'] ?? null,
            'last_return_usage_at' => $outcome['last_return_usage_at'] ?? $outcome['lastReturnUsage'] ?? null,
            'referral_count' => $outcome['referral_count'] ?? $outcome['referralCount'] ?? null,
            'last_referral_at' => $outcome['last_referral_at'] ?? $outcome['lastReferral'] ?? null,
        ];
    }
}
