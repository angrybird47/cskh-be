<?php

namespace App\Services;

use App\Helpers\PhoneHelper;
use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CustomerQueryService
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 50);
        $perPage = min(max($perPage, 1), 100);

        return $this->query($filters)->paginate($perPage);
    }

    private function query(array $filters): Builder
    {
        $query = Customer::query()
            ->select('customers.*')
            ->with([
                'profile',
                'metric',
                'processTracking',
                'outcome',
                'preferenceTags',
                'bookings' => fn ($booking) => $booking->latest('booking_date')->latest('id'),
                'bookings.venue',
                'bookings.cskhActions',
                'bookings.outcome',
                'timelines' => fn ($timeline) => $timeline->latest('event_at')->latest('id'),
                'insights' => fn ($insight) => $insight->latest('recorded_at')->latest('id'),
                'insights.recordedBy',
                'insights.tags',
            ])
            ->leftJoin('customer_metrics as sort_metrics', 'sort_metrics.customer_id', '=', 'customers.id');

        $this->applySearch($query, $filters['search'] ?? null);

        if (! empty($filters['tier'])) {
            $query->whereHas('metric', fn (Builder $metric) => $metric->where('tier', $filters['tier']));
        }

        if (! empty($filters['relationship_stage'])) {
            $query->whereHas(
                'metric',
                fn (Builder $metric) => $metric->where('relationship_stage', (int) $filters['relationship_stage'])
            );
        }

        if (! empty($filters['area'])) {
            $query->whereHas('profile', fn (Builder $profile) => $profile->where('area', $filters['area']));
        }

        if (! empty($filters['device'])) {
            $query->whereHas('profile', fn (Builder $profile) => $profile->where('device', $filters['device']));
        }

        if (! empty($filters['tag'])) {
            $query->whereHas(
                'preferenceTags',
                fn (Builder $tag) => $tag->where('tag_value', $filters['tag'])
            );
        }

        $this->applyTouchpoint($query, $filters['touchpoint'] ?? null);

        return $query
            ->orderByDesc('sort_metrics.credit')
            ->orderByDesc('customers.id');
    }

    private function applySearch(Builder $query, ?string $search): void
    {
        if ($search === null || $search === '') {
            return;
        }

        $phone = PhoneHelper::normalize($search);

        $query->where(function (Builder $query) use ($search, $phone) {
            $query->where('customers.name', 'like', "%{$search}%");

            if ($phone !== null && $phone !== '') {
                $query->orWhere('customers.phone', 'like', "{$phone}%");
            }
        });
    }

    private function applyTouchpoint(Builder $query, ?string $touchpoint): void
    {
        if ($touchpoint === null || $touchpoint === '' || $touchpoint === 'all') {
            return;
        }

        if (ctype_digit($touchpoint)) {
            $query->whereHas(
                'metric',
                fn (Builder $metric) => $metric->where('relationship_stage', (int) $touchpoint)
            );

            return;
        }

        $processColumns = [
            'confirmation' => 'confirmation_count',
            'personalization' => 'personalization_count',
            'experience_check' => 'experience_check_count',
            'nurturing' => 'nurturing_count',
            'insight_update' => 'insight_update_count',
        ];

        $bookingActionColumns = [
            'confirmation' => 'sent_confirmation',
            'personalization' => 'sent_menu_info',
            'experience_check' => 'provided_recommendation',
            'nurturing' => 'set_expectation',
        ];

        $outcomeColumns = [
            'chat_response' => 'chat_response_count',
            'rebooking' => 'rebooking_count',
            'positive_feedback' => 'positive_feedback_count',
            'proactive_contact' => 'proactive_contact_count',
            'return_usage' => 'return_usage_count',
            'referral' => 'referral_count',
        ];

        $bookingOutcomeColumns = [
            'chat_response' => 'customer_initiated_contact',
            'rebooking' => 'repeat_booking',
            'positive_feedback' => 'positive_feedback',
            'proactive_contact' => 'recognized_as_assistant',
            'return_usage' => 'became_advocate',
            'referral' => 'referred_others',
        ];

        if (isset($processColumns[$touchpoint])) {
            if ($touchpoint === 'insight_update') {
                $query->whereHas('insights');

                return;
            }

            $query->whereHas(
                'bookings.cskhActions',
                fn (Builder $action) => $action->where($bookingActionColumns[$touchpoint], true)
            );
        }

        if (isset($outcomeColumns[$touchpoint])) {
            $query->whereHas(
                'bookings.outcome',
                fn (Builder $outcome) => $outcome->where($bookingOutcomeColumns[$touchpoint], true)
            );
        }
    }
}
