<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class CustomerTouchpointAggregateService
{
    private array $processMap = [
        'confirmation_count' => 'sent_confirmation',
        'personalization_count' => 'sent_menu_info',
        'experience_check_count' => 'provided_recommendation',
        'nurturing_count' => 'set_expectation',
    ];

    private array $processLastMap = [
        'last_confirmation_at' => 'sent_confirmation',
        'last_personalization_at' => 'sent_menu_info',
        'last_experience_check_at' => 'provided_recommendation',
        'last_nurturing_at' => 'set_expectation',
    ];

    private array $outcomeMap = [
        'chat_response_count' => 'customer_initiated_contact',
        'rebooking_count' => 'repeat_booking',
        'positive_feedback_count' => 'positive_feedback',
        'proactive_contact_count' => 'recognized_as_assistant',
        'return_usage_count' => 'became_advocate',
        'referral_count' => 'referred_others',
    ];

    private array $outcomeLastMap = [
        'last_chat_response_at' => 'customer_initiated_contact',
        'last_rebooking_at' => 'repeat_booking',
        'last_positive_feedback_at' => 'positive_feedback',
        'last_proactive_contact_at' => 'recognized_as_assistant',
        'last_return_usage_at' => 'became_advocate',
        'last_referral_at' => 'referred_others',
    ];

    public function sync(Customer $customer): void
    {
        $customer->processTracking()->updateOrCreate(
            ['customer_id' => $customer->id],
            $this->processPayload($customer)
        );

        $customer->outcome()->updateOrCreate(
            ['customer_id' => $customer->id],
            $this->outcomePayload($customer)
        );
    }

    private function processPayload(Customer $customer): array
    {
        $payload = [];

        foreach ($this->processMap as $field => $column) {
            $payload[$field] = $this->bookingActionCount($customer, $column);
        }

        foreach ($this->processLastMap as $field => $column) {
            $payload[$field] = $this->bookingActionLastAt($customer, $column);
        }

        return $payload;
    }

    private function outcomePayload(Customer $customer): array
    {
        $payload = [];

        foreach ($this->outcomeMap as $field => $column) {
            $payload[$field] = $this->bookingOutcomeCount($customer, $column);
        }

        foreach ($this->outcomeLastMap as $field => $column) {
            $payload[$field] = $this->bookingOutcomeLastAt($customer, $column);
        }

        return $payload;
    }

    private function bookingActionCount(Customer $customer, string $column): int
    {
        return (int) $this->bookingActionQuery($customer, $column)->count();
    }

    private function bookingActionLastAt(Customer $customer, string $column): ?string
    {
        return $this->bookingActionQuery($customer, $column)->max('bookings.booking_date');
    }

    private function bookingOutcomeCount(Customer $customer, string $column): int
    {
        return (int) $this->bookingOutcomeQuery($customer, $column)->count();
    }

    private function bookingOutcomeLastAt(Customer $customer, string $column): ?string
    {
        return $this->bookingOutcomeQuery($customer, $column)->max('bookings.booking_date');
    }

    private function bookingActionQuery(Customer $customer, string $column)
    {
        return DB::table('bookings')
            ->join('booking_cskh_actions', 'booking_cskh_actions.booking_id', '=', 'bookings.id')
            ->where('bookings.customer_id', $customer->id)
            ->whereNotIn('bookings.status', ['cancelled', 'no_show'])
            ->where("booking_cskh_actions.{$column}", true);
    }

    private function bookingOutcomeQuery(Customer $customer, string $column)
    {
        return DB::table('bookings')
            ->join('booking_outcomes', 'booking_outcomes.booking_id', '=', 'bookings.id')
            ->where('bookings.customer_id', $customer->id)
            ->whereNotIn('bookings.status', ['cancelled', 'no_show'])
            ->where("booking_outcomes.{$column}", true);
    }
}
