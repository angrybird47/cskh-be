<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Models\CustomerInsight;
use App\Models\CustomerPreferenceTag;
use App\Models\CustomerTimeline;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class CskhCustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tags = $this->groupPreferenceTags();
        $bookings = $this->relationLoaded('bookings') ? $this->bookings : collect();
        $bookingAggregateSource = $bookings
            ->filter(fn (Booking $booking) => ! in_array($booking->status, ['cancelled', 'no_show'], true))
            ->values();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'status' => $this->status,
            'birthday' => $this->formatDate($this->profile?->birthday),
            'gender' => $this->genderLabel($this->profile?->gender),
            'occupation' => $this->profile?->occupation,
            'company' => $this->profile?->company,
            'area' => $this->profile?->area,
            'behaviorGroup' => $this->profile?->behavior_group,
            'device' => $this->profile?->device,
            'timePreference' => $this->profile?->time_preference ?: $this->timePreference($bookingAggregateSource),
            'venueTypes' => $this->profileVenueTypes() ?: $this->venueTypes($bookingAggregateSource),
            'groupSize' => $this->profile?->group_size ?: $this->groupSize($bookingAggregateSource),
            'advanceBooking' => $this->profile?->advance_booking ?: $this->advanceBooking($bookingAggregateSource),
            'favoriteStyle' => $this->firstTag($tags, 'preferred_vibe'),
            'favoriteRestaurant' => $this->favoriteRestaurant($bookings),
            'favoriteDish' => $this->firstTag($tags, 'favorite_food'),
            'orderCount' => (int) ($this->metric?->order_count ?? 0),
            'tier' => $this->metric?->tier ?? 'silver',
            'interactionStage' => (int) ($this->metric?->relationship_stage ?? 1),
            'interactionCount' => (int) ($this->metric?->interaction_count ?? 0),
            'credit' => (float) ($this->metric?->credit ?? 0),
            'averageBill' => (float) ($this->metric?->average_bill ?? 0),
            'frequency' => (int) ($this->metric?->frequency ?? 0),
            'frequencyAt' => $this->formatDate($this->metric?->frequency_at),
            'firstOrder' => $this->formatDate($this->metric?->first_order_at),
            'lastOrder' => $this->formatDate($this->metric?->last_order_at),
            'cancelRate' => (float) ($this->metric?->cancel_rate ?? 0),
            'returnRate' => (float) ($this->metric?->return_rate ?? 0),
            'referralCount' => (int) ($this->metric?->referral_count ?? 0),
            'process' => $this->processPayload(),
            'outcome' => $this->outcomePayload(),
            'bookingPurpose' => $tags['booking_for'] ?? [],
            'bookingFor' => $this->firstTag($tags, 'booking_for'),
            'preferredVibe' => $tags['preferred_vibe'] ?? [],
            'favoriteFoods' => $tags['favorite_food'] ?? [],
            'mustHaves' => $tags['must_have'] ?? [],
            'requirements' => $tags['must_have'] ?? [],
            'concerns' => $tags['pain_point'] ?? [],
            'recentBookings' => $this->whenLoaded(
                'bookings',
                fn () => $this->bookings->map(fn (Booking $booking) => $this->bookingPayload($booking))->values()
            ),
            'timeline' => $this->whenLoaded(
                'timelines',
                fn () => $this->timelines->map(fn (CustomerTimeline $timeline) => $this->timelinePayload($timeline))->values()
            ),
            'insightEntries' => $this->whenLoaded(
                'insights',
                fn () => $this->insights->map(fn (CustomerInsight $insight) => $this->insightPayload($insight))->values()
            ),
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }

    private function groupPreferenceTags(): array
    {
        if (! $this->relationLoaded('preferenceTags')) {
            return [];
        }

        return $this->preferenceTags
            ->groupBy('tag_type')
            ->map(fn ($tags) => $tags->map(fn (CustomerPreferenceTag $tag) => $tag->tag_value)->values()->all())
            ->all();
    }

    private function processPayload(): array
    {
        return [
            'confirmationCount' => $this->bookingCskhCount('sent_confirmation'),
            'lastConfirmation' => $this->formatDateTime($this->bookingCskhLastAt('sent_confirmation')),
            'personalizationCount' => $this->bookingCskhCount('sent_menu_info'),
            'lastPersonalization' => $this->formatDateTime($this->bookingCskhLastAt('sent_menu_info')),
            'experienceCheckCount' => $this->bookingCskhCount('provided_recommendation'),
            'lastExperienceCheck' => $this->formatDateTime($this->bookingCskhLastAt('provided_recommendation')),
            'nurturingCount' => $this->bookingCskhCount('set_expectation'),
            'lastNurturing' => $this->formatDateTime($this->bookingCskhLastAt('set_expectation')),
            'insightUpdateCount' => $this->insightUpdateCount(),
            'lastInsightUpdate' => $this->formatDateTime($this->lastInsightUpdateAt()),
        ];
    }

    private function outcomePayload(): array
    {
        return [
            'chatResponseCount' => $this->bookingOutcomeCount('customer_initiated_contact'),
            'lastChatResponse' => $this->formatDateTime($this->bookingOutcomeLastAt('customer_initiated_contact')),
            'rebookingCount' => $this->bookingOutcomeCount('repeat_booking'),
            'lastRebooking' => $this->formatDateTime($this->bookingOutcomeLastAt('repeat_booking')),
            'positiveFeedbackCount' => $this->bookingOutcomeCount('positive_feedback'),
            'lastPositiveFeedback' => $this->formatDateTime($this->bookingOutcomeLastAt('positive_feedback')),
            'proactiveContactCount' => $this->bookingOutcomeCount('recognized_as_assistant'),
            'lastProactiveContact' => $this->formatDateTime($this->bookingOutcomeLastAt('recognized_as_assistant')),
            'returnUsageCount' => $this->bookingOutcomeCount('became_advocate'),
            'lastReturnUsage' => $this->formatDateTime($this->bookingOutcomeLastAt('became_advocate')),
            'referralCount' => $this->bookingOutcomeCount('referred_others'),
            'lastReferral' => $this->formatDateTime($this->bookingOutcomeLastAt('referred_others')),
        ];
    }

    private function bookingPayload(Booking $booking): array
    {
        return [
            'id' => $booking->id,
            'date' => $this->formatDate($booking->booking_date),
            'time' => $booking->booking_time,
            'venue' => $booking->venue?->name,
            'type' => $booking->venue?->type,
            'area' => $booking->venue?->area,
            'guests' => (int) $booking->guests,
            'amount' => (float) $booking->amount,
            'status' => $booking->status,
            'notes' => $booking->notes,
            'customerRequest' => $booking->customer_request,
            'consultantAdvice' => $booking->consultant_advice,
            'workingNote' => $booking->working_note,
            'menuItems' => $booking->menu_items ?? [],
            'cskh' => [
                'sentConfirmation' => (bool) $booking->cskhActions?->sent_confirmation,
                'sentMenuInfo' => (bool) $booking->cskhActions?->sent_menu_info,
                'providedRecommendation' => (bool) $booking->cskhActions?->provided_recommendation,
                'personalizedOpening' => (bool) $booking->cskhActions?->personalized_opening,
                'introducedRole' => (bool) $booking->cskhActions?->introduced_role,
                'askedBeyondBooking' => (bool) $booking->cskhActions?->asked_beyond_booking,
                'setExpectation' => (bool) $booking->cskhActions?->set_expectation,
            ],
            'outcome' => [
                'positiveFeedback' => (bool) $booking->outcome?->positive_feedback,
                'recognizedAsAssistant' => (bool) $booking->outcome?->recognized_as_assistant,
                'customerInitiatedContact' => (bool) $booking->outcome?->customer_initiated_contact,
                'repeatBooking' => (bool) $booking->outcome?->repeat_booking,
                'referredOthers' => (bool) $booking->outcome?->referred_others,
                'becameAdvocate' => (bool) $booking->outcome?->became_advocate,
            ],
        ];
    }

    private function timelinePayload(CustomerTimeline $timeline): array
    {
        return [
            'id' => $timeline->id,
            'date' => $this->formatDateTime($timeline->event_at),
            'type' => $timeline->type,
            'action' => $timeline->action,
            'details' => $timeline->details,
            'metadata' => $timeline->metadata,
        ];
    }

    private function insightPayload(CustomerInsight $insight): array
    {
        $tags = $insight->tags
            ->groupBy('tag_type')
            ->map(fn ($items) => $items->pluck('tag_value')->values()->all());

        return [
            'id' => (string) $insight->id,
            'timestamp' => $this->formatDateTime($insight->recorded_at),
            'recordedBy' => $insight->recordedBy?->name,
            'recordedByInitials' => $insight->recordedBy?->initials,
            'source' => $insight->source,
            'relationshipLevels' => array_values(array_filter([(int) $insight->relationship_stage])),
            'insights' => [
                'personality' => $tags->get('personality', []),
                'interests' => $tags->get('interest', []),
                'delighters' => $tags->get('delighter', []),
                'concerns' => $tags->get('concern', []),
                'remember' => $tags->get('remember', []),
            ],
        ];
    }

    private function favoriteRestaurant($bookings): ?string
    {
        if (! $bookings || $bookings->isEmpty()) {
            return null;
        }

        return $bookings->first()?->venue?->name;
    }

    private function profileVenueTypes(): array
    {
        $venueTypes = $this->profile?->venue_types;

        return is_array($venueTypes) ? array_values(array_filter($venueTypes)) : [];
    }

    private function bookingCskhCount(string $column): int
    {
        if ($this->relationLoaded('bookings')) {
            return $this->validBookings($this->bookings)
                ->filter(fn (Booking $booking) => (bool) ($booking->cskhActions?->{$column} ?? false))
                ->count();
        }

        return $this->bookingCskhQuery($column)->count();
    }

    private function bookingCskhLastAt(string $column)
    {
        if ($this->relationLoaded('bookings')) {
            return $this->validBookings($this->bookings)
                ->filter(fn (Booking $booking) => (bool) ($booking->cskhActions?->{$column} ?? false))
                ->sortByDesc(fn (Booking $booking) => $this->bookingDateTime($booking)?->timestamp ?? 0)
                ->map(fn (Booking $booking) => $this->bookingDateTime($booking))
                ->first();
        }

        return $this->bookingCskhQuery($column)->max('bookings.booking_date');
    }

    private function bookingOutcomeCount(string $column): int
    {
        if ($this->relationLoaded('bookings')) {
            return $this->validBookings($this->bookings)
                ->filter(fn (Booking $booking) => (bool) ($booking->outcome?->{$column} ?? false))
                ->count();
        }

        return $this->bookingOutcomeQuery($column)->count();
    }

    private function bookingOutcomeLastAt(string $column)
    {
        if ($this->relationLoaded('bookings')) {
            return $this->validBookings($this->bookings)
                ->filter(fn (Booking $booking) => (bool) ($booking->outcome?->{$column} ?? false))
                ->sortByDesc(fn (Booking $booking) => $this->bookingDateTime($booking)?->timestamp ?? 0)
                ->map(fn (Booking $booking) => $this->bookingDateTime($booking))
                ->first();
        }

        return $this->bookingOutcomeQuery($column)->max('bookings.booking_date');
    }

    private function bookingCskhQuery(string $column)
    {
        return $this->bookings()
            ->join('booking_cskh_actions', 'booking_cskh_actions.booking_id', '=', 'bookings.id')
            ->whereNotIn('bookings.status', ['cancelled', 'no_show'])
            ->where("booking_cskh_actions.{$column}", true);
    }

    private function bookingOutcomeQuery(string $column)
    {
        return $this->bookings()
            ->join('booking_outcomes', 'booking_outcomes.booking_id', '=', 'bookings.id')
            ->whereNotIn('bookings.status', ['cancelled', 'no_show'])
            ->where("booking_outcomes.{$column}", true);
    }

    private function validBookings($bookings)
    {
        return $bookings
            ->filter(fn (Booking $booking) => ! in_array($booking->status, ['cancelled', 'no_show'], true))
            ->values();
    }

    private function bookingDateTime(Booking $booking): ?Carbon
    {
        if (! $booking->booking_date) {
            return null;
        }

        return Carbon::parse($booking->booking_date->format('Y-m-d').' '.($booking->booking_time ?? '00:00:00'));
    }

    private function insightUpdateCount(): int
    {
        if ($this->relationLoaded('insights')) {
            return $this->insights->count();
        }

        return $this->insights()->count();
    }

    private function lastInsightUpdateAt()
    {
        if ($this->relationLoaded('insights')) {
            return $this->insights->max('recorded_at') ?? $this->processTracking?->last_insight_update_at;
        }

        return $this->insights()->max('recorded_at') ?? $this->processTracking?->last_insight_update_at;
    }

    private function timePreference($bookings): ?string
    {
        if (! $bookings || $bookings->isEmpty()) {
            return null;
        }

        return $bookings
            ->filter(fn (Booking $booking) => $booking->booking_time)
            ->map(fn (Booking $booking) => $this->timeSlotLabel((int) Carbon::parse($booking->booking_time)->format('H')))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->keys()
            ->first();
    }

    private function venueTypes($bookings): array
    {
        if (! $bookings || $bookings->isEmpty()) {
            return [];
        }

        return $bookings
            ->pluck('venue.type')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function groupSize($bookings): ?string
    {
        if (! $bookings || $bookings->isEmpty()) {
            return null;
        }

        $averageGuests = (int) round($bookings->avg('guests'));

        return $averageGuests > 0 ? $averageGuests.' nguoi' : null;
    }

    private function advanceBooking($bookings): ?string
    {
        if (! $bookings || $bookings->isEmpty()) {
            return null;
        }

        $averageDays = (int) round($bookings
            ->filter(fn (Booking $booking) => $booking->booking_date && $booking->created_at)
            ->map(fn (Booking $booking) => max(0, Carbon::parse($booking->created_at)->startOfDay()->diffInDays(
                Carbon::parse($booking->booking_date)->startOfDay(),
                false
            )))
            ->avg());

        return $averageDays > 0 ? $averageDays.' ngay' : 'Trong ngay';
    }

    private function timeSlotLabel(int $hour): string
    {
        return match (true) {
            $hour >= 5 && $hour < 11 => 'Buoi sang',
            $hour >= 11 && $hour < 14 => 'Buoi trua',
            $hour >= 14 && $hour < 18 => 'Buoi chieu',
            default => 'Buoi toi',
        };
    }

    private function firstTag(array $tags, string $type): ?string
    {
        return $tags[$type][0] ?? null;
    }

    private function genderLabel(?string $gender): ?string
    {
        return match ($gender) {
            'male' => 'Nam',
            'female' => 'Nu',
            'other' => 'Khac',
            default => null,
        };
    }

    private function formatDate($value): ?string
    {
        return $value ? Carbon::parse($value)->format('d/m/Y') : null;
    }

    private function formatDateTime($value): ?string
    {
        return $value ? Carbon::parse($value)->format('d/m/Y H:i') : null;
    }

}
