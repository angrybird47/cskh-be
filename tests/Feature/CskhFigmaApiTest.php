<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerInsight;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CskhFigmaApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_screen_1_customer_list_filters_and_customer_crud(): void
    {
        $customer = $this->createCustomerFixture();
        $this->createInsightFixture($customer);

        $this->getJson('/api/v1/customers?search=Nguyen%20Van&tier=diamond&relationship_stage=6&touchpoint=insight_update')
            ->assertOk()
            ->assertJsonPath('data.0.id', $customer->id)
            ->assertJsonPath('data.0.name', 'Nguyen Van API Test')
            ->assertJsonPath('data.0.tier', 'diamond')
            ->assertJsonPath('data.0.interactionStage', 6)
            ->assertJsonPath('data.0.process.insightUpdateCount', 1)
            ->assertJsonPath('data.0.outcome.rebookingCount', 1)
            ->assertJsonPath('data.0.credit', 4850)
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'name',
                    'phone',
                    'tier',
                    'interactionStage',
                    'process',
                    'outcome',
                    'credit',
                    'averageBill',
                    'frequency',
                    'frequencyAt',
                    'lastOrder',
                    'recentBookings',
                    'timeline',
                    'insightEntries',
                ]],
                'links',
                'meta',
            ])
            ->assertJsonPath('data.0.timeline.0.type', 'insight')
            ->assertJsonPath('data.0.insightEntries.0.insights.personality.0', 'quyet doan');

        $this->putJson("/api/v1/customers/{$customer->id}/process-outcome", [
            'process' => [
                'confirmationCount' => 30,
                'personalizationCount' => 25,
                'experienceCheckCount' => 23,
                'nurturingCount' => 19,
                'insightUpdateCount' => 16,
                'lastInsightUpdate' => '2026-03-29 10:00:00',
            ],
            'outcome' => [
                'chatResponseCount' => 27,
                'rebookingCount' => 29,
                'positiveFeedbackCount' => 26,
                'proactiveContactCount' => 13,
                'returnUsageCount' => 28,
                'referralCount' => 9,
                'lastReferral' => '2026-03-29 11:00:00',
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.process.confirmationCount', 1)
            ->assertJsonPath('data.process.insightUpdateCount', 1)
            ->assertJsonPath('data.outcome.chatResponseCount', 0)
            ->assertJsonPath('data.outcome.referralCount', 1);

        $this->assertDatabaseHas('customer_process_trackings', [
            'customer_id' => $customer->id,
            'confirmation_count' => 1,
            'insight_update_count' => 1,
        ]);

        $this->assertDatabaseHas('customer_outcomes', [
            'customer_id' => $customer->id,
            'chat_response_count' => 0,
            'referral_count' => 1,
        ]);

        $phone = '090'.random_int(1000000, 9999999);
        $defaultTimestampCustomerId = $this->postJson('/api/v1/customers', [
            'name' => 'Default Timestamp Customer',
            'phone' => '089'.random_int(1000000, 9999999),
            'status' => 'active',
        ])
            ->assertCreated()
            ->assertJsonPath('data.frequency', 0)
            ->assertJsonPath('data.frequencyAt', now()->format('d/m/Y'))
            ->assertJsonPath('data.lastOrder', now()->format('d/m/Y'))
            ->json('data.id');

        $this->assertDatabaseHas('customer_metrics', [
            'customer_id' => $defaultTimestampCustomerId,
        ]);

        $createdId = $this->postJson('/api/v1/customers', [
            'name' => 'Created Customer',
            'phone' => $phone,
            'email' => 'created.'.random_int(1000, 9999).'@example.test',
            'frequency' => 2,
            'frequencyAt' => '2026-06-03 08:00:00',
            'lastOrder' => '2026-06-03 14:30:00',
            'profile' => [
                'gender' => 'female',
                'birthday' => '1991-02-03',
                'occupation' => 'Marketing',
                'company' => 'TGC',
                'area' => 'Quan 1',
                'behavior_group' => 'foodie',
                'device' => 'iphone',
                'timePreference' => 'Buoi toi',
                'venueTypes' => ['vietnamese'],
                'groupSize' => '3 nguoi',
                'advanceBooking' => '7 ngay',
            ],
            'preference_tags' => [
                'booking_for' => ['cong ty'],
                'preferred_vibe' => ['chill'],
                'favorite_food' => ['steak'],
                'must_have' => ['vip room'],
                'pain_point' => ['cho lau'],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Created Customer')
            ->assertJsonPath('data.tier', 'silver')
            ->assertJsonPath('data.frequency', 2)
            ->assertJsonPath('data.frequencyAt', '03/06/2026')
            ->assertJsonPath('data.lastOrder', '03/06/2026')
            ->assertJsonPath('data.timePreference', 'Buoi toi')
            ->assertJsonPath('data.venueTypes.0', 'vietnamese')
            ->assertJsonPath('data.groupSize', '3 nguoi')
            ->assertJsonPath('data.advanceBooking', '7 ngay')
            ->json('data.id');

        $this->putJson("/api/v1/customers/{$createdId}", [
            'name' => 'Updated Customer',
            'phone' => $phone,
            'status' => 'active',
            'frequency' => 3,
            'frequencyAt' => '2026-06-04 08:45:00',
            'lastOrder' => '2026-06-04 09:15:00',
            'profile' => [
                'gender' => 'female',
                'birthday' => '1991-02-03',
                'occupation' => 'Sales',
                'timePreference' => 'Buoi trua',
                'venueTypes' => ['fine_dining', 'japanese'],
                'groupSize' => '4 nguoi',
                'advanceBooking' => '5 ngay',
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Customer')
            ->assertJsonPath('data.occupation', 'Sales')
            ->assertJsonPath('data.frequency', 3)
            ->assertJsonPath('data.frequencyAt', '04/06/2026')
            ->assertJsonPath('data.lastOrder', '04/06/2026')
            ->assertJsonPath('data.timePreference', 'Buoi trua')
            ->assertJsonPath('data.venueTypes.0', 'fine_dining')
            ->assertJsonPath('data.venueTypes.1', 'japanese')
            ->assertJsonPath('data.groupSize', '4 nguoi')
            ->assertJsonPath('data.advanceBooking', '5 ngay');

        $this->deleteJson("/api/v1/customers/{$createdId}")
            ->assertOk()
            ->assertJsonPath('message', 'Xóa khách hàng thành công.');

        $this->assertDatabaseMissing('customers', ['id' => $createdId]);
    }

    public function test_screen_2_tgc_credit_config_modal_apis(): void
    {
        $this->getJson('/api/v1/tgc-credit-config')
            ->assertOk()
            ->assertJsonPath('data.averageBillWeight', 0.001)
            ->assertJsonPath('data.orderCountWeight', 50)
            ->assertJsonPath('data.diamondThreshold', 4500);

        $payload = [
            'averageBillWeight' => 0.002,
            'orderCountWeight' => 60,
            'lifetimeWeight' => 110,
            'recencyWeight' => 30,
            'silverThreshold' => 600,
            'goldThreshold' => 1600,
            'platinumThreshold' => 3100,
            'diamondThreshold' => 4600,
        ];

        $this->postJson('/api/v1/tgc-credit-config', $payload)
            ->assertCreated()
            ->assertJsonPath('data.averageBillWeight', 0.002)
            ->assertJsonPath('data.orderCountWeight', 60)
            ->assertJsonPath('data.diamondThreshold', 4600)
            ->assertJsonPath('data.isActive', true);

        $this->putJson('/api/v1/tgc-credit-config', array_merge($payload, [
            'diamondThreshold' => 5000,
        ]))
            ->assertOk()
            ->assertJsonPath('data.diamondThreshold', 5000);

        $this->postJson('/api/v1/tgc-credit-config/recalculate')
            ->assertOk()
            ->assertJsonPath('updated', 0);
    }

    public function test_update_customer_tier_by_customer_id_only_changes_metric_tier(): void
    {
        $customer = $this->createCustomerFixture();
        $before = $customer->metric()->firstOrFail()->getAttributes();

        $this->patchJson("/api/v1/customers/{$customer->id}/tier", [
            'tier' => 'gold',
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.tier', 'gold');

        $after = $customer->metric()->firstOrFail()->getAttributes();

        $this->assertSame('gold', $after['tier']);
        $this->assertSame(
            collect($before)->except('tier')->all(),
            collect($after)->except('tier')->all()
        );

        $this->patchJson("/api/v1/customers/{$customer->id}/tier", [
            'tier' => 'invalid-rank',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tier');

        $this->patchJson('/api/v1/customers/999999999/tier', [
            'tier' => 'diamond',
        ])->assertNotFound();
    }

    public function test_screen_3_customer_profile_drawer_apis(): void
    {
        $customer = $this->createCustomerFixture();
        $this->createInsightFixture($customer);

        $this->getJson("/api/v1/customers/{$customer->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.name', 'Nguyen Van API Test')
            ->assertJsonPath('data.gender', 'Nam')
            ->assertJsonPath('data.tier', 'diamond')
            ->assertJsonPath('data.credit', 4850)
            ->assertJsonPath('data.favoriteDish', 'bo bit tet')
            ->assertJsonPath('data.bookingFor', 'cong ty')
            ->assertJsonPath('data.process.confirmationCount', 1)
            ->assertJsonPath('data.outcome.referralCount', 1)
            ->assertJsonMissingPath('data.profile360')
            ->assertJsonMissingPath('data.potentialServices')
            ->assertJsonStructure([
                'data' => [
                    'timePreference',
                    'venueTypes',
                    'groupSize',
                    'advanceBooking',
                    'recentBookings',
                    'timeline',
                    'insightEntries',
                ],
            ]);

        $this->getJson("/api/v1/customers/{$customer->id}/insights")
            ->assertOk()
            ->assertJsonPath('data.0.customerId', $customer->id)
            ->assertJsonPath('data.0.insights.personality.0', 'quyet doan');
    }

    public function test_screen_4_add_insight_modal_crud_apis(): void
    {
        $customer = $this->createCustomerFixture();
        $user = $this->createStaffUser();

        $this->getJson('/api/v1/insight-sources')
            ->assertOk()
            ->assertJsonPath('data.0.value', 'booking')
            ->assertJsonPath('data.1.value', 'experience_feedback');

        $insightId = $this->postJson("/api/v1/customers/{$customer->id}/insights", [
            'recordedById' => $user->id,
            'recordedAt' => '2026-03-26 10:30:00',
            'source' => 'experience_feedback',
            'relationshipStage' => 5,
            'tags' => [
                'personality' => ['than thien'],
                'interests' => ['cafe'],
                'delighters' => ['phuc vu nhanh'],
                'concerns' => ['cho lau'],
                'remember' => ['vip room'],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.customerId', $customer->id)
            ->assertJsonPath('data.source', 'experience_feedback')
            ->assertJsonPath('data.relationshipLevels.0', 5)
            ->assertJsonPath('data.insights.remember.0', 'vip room')
            ->json('data.id');

        $this->assertDatabaseHas('customer_process_trackings', [
            'customer_id' => $customer->id,
            'insight_update_count' => 1,
        ]);

        $this->putJson("/api/v1/insights/{$insightId}", [
            'recordedById' => $user->id,
            'recordedAt' => '2026-03-27 09:00:00',
            'source' => 'periodic_checkin',
            'relationshipStage' => 6,
            'tags' => [
                'personality' => ['diem tinh'],
                'remember' => ['ban gan cua so'],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.source', 'periodic_checkin')
            ->assertJsonPath('data.relationshipLevels.0', 6)
            ->assertJsonPath('data.insights.personality.0', 'diem tinh')
            ->assertJsonPath('data.insights.remember.0', 'ban gan cua so');

        $this->deleteJson("/api/v1/insights/{$insightId}")
            ->assertOk()
            ->assertJsonPath('message', 'Da xoa ghi nhan insight.');

        $this->assertDatabaseMissing('customer_insights', ['id' => $insightId]);
        $this->assertDatabaseHas('customer_process_trackings', [
            'customer_id' => $customer->id,
            'insight_update_count' => 0,
        ]);
    }

    private function createCustomerFixture(): Customer
    {
        $customer = Customer::create([
            'name' => 'Nguyen Van API Test',
            'phone' => '091'.random_int(1000000, 9999999),
            'email' => 'customer.'.random_int(1000, 9999).'@example.test',
            'status' => 'active',
        ]);

        $customer->profile()->create([
            'birthday' => '1985-05-15',
            'gender' => 'male',
            'occupation' => 'Quan ly Marketing',
            'company' => 'FPT Corporation',
            'area' => 'Quan 2, TP.HCM',
            'behavior_group' => 'foodie',
            'device' => 'Samsung',
            'time_preference' => 'Buoi toi',
            'venue_types' => ['fine_dining', 'japanese'],
            'group_size' => '4 nguoi',
            'advance_booking' => '5 ngay',
        ]);

        $customer->metric()->create([
            'order_count' => 28,
            'credit' => 4850,
            'average_bill' => 2500000,
            'frequency' => 4,
            'frequency_at' => '2026-03-25 00:00:00',
            'first_order_at' => '2024-01-01',
            'last_order_at' => '2026-03-25',
            'tier' => 'diamond',
            'relationship_stage' => 6,
            'interaction_count' => 99,
            'cancel_rate' => 5,
            'return_rate' => 85,
            'referral_count' => 8,
        ]);

        $customer->processTracking()->create([
            'confirmation_count' => 28,
            'personalization_count' => 24,
            'experience_check_count' => 22,
            'nurturing_count' => 18,
            'insight_update_count' => 15,
            'last_insight_update_at' => '2026-03-26 10:30:00',
        ]);

        $customer->outcome()->create([
            'chat_response_count' => 26,
            'rebooking_count' => 28,
            'positive_feedback_count' => 25,
            'proactive_contact_count' => 12,
            'return_usage_count' => 27,
            'referral_count' => 8,
        ]);

        foreach ([
            'booking_for' => ['cong ty'],
            'preferred_vibe' => ['chill'],
            'favorite_food' => ['bo bit tet'],
            'must_have' => ['dau o to'],
            'pain_point' => ['cho khong dep'],
        ] as $type => $values) {
            foreach ($values as $value) {
                $customer->preferenceTags()->create([
                    'tag_type' => $type,
                    'tag_value' => $value,
                ]);
            }
        }

        $customer->timelines()->create([
            'event_at' => '2026-03-26 10:30:00',
            'type' => 'insight',
            'action' => 'Cap nhat insight khach hang',
            'details' => 'Fixture timeline',
            'metadata' => ['source' => 'experience_feedback'],
        ]);

        $booking = $customer->bookings()->create([
            'booking_date' => '2026-03-25',
            'booking_time' => '20:00:00',
            'guests' => 4,
            'amount' => 2500000,
            'status' => 'completed',
            'notes' => 'Fixture booking',
        ]);

        $booking->cskhActions()->create([
            'sent_confirmation' => true,
            'sent_menu_info' => true,
            'provided_recommendation' => true,
            'personalized_opening' => true,
            'introduced_role' => true,
            'asked_beyond_booking' => true,
            'set_expectation' => true,
        ]);

        $booking->outcome()->create([
            'positive_feedback' => true,
            'recognized_as_assistant' => true,
            'customer_initiated_contact' => false,
            'repeat_booking' => true,
            'referred_others' => true,
            'became_advocate' => true,
        ]);

        return $customer;
    }

    private function createInsightFixture(Customer $customer): CustomerInsight
    {
        $insight = $customer->insights()->create([
            'recorded_by' => $this->createStaffUser()->id,
            'recorded_at' => '2026-03-26 10:30:00',
            'source' => 'experience_feedback',
            'relationship_stage' => 6,
        ]);

        foreach ([
            'personality' => 'quyet doan',
            'interest' => 'wine',
            'delighter' => 'phuc vu nhanh',
            'concern' => 'tieng on',
            'remember' => 'vip room',
        ] as $type => $value) {
            $insight->tags()->create([
                'tag_type' => $type,
                'tag_value' => $value,
            ]);
        }

        return $insight;
    }

    private function createStaffUser(): User
    {
        return User::query()->firstOrCreate(
            ['email' => 'cskh-test@example.test'],
            [
                'name' => 'CSKH Test',
                'initials' => 'CT',
                'password' => Hash::make('password'),
                'role' => 'cskh',
            ]
        );
    }
}
