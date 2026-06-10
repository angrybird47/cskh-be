<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingCskhAction;
use App\Models\BookingOutcome;
use App\Models\Customer;
use App\Models\CustomerInsight;
use App\Models\CustomerInsightTag;
use App\Models\CustomerMetric;
use App\Models\CustomerOutcome;
use App\Models\CustomerPreferenceTag;
use App\Models\CustomerProcessTracking;
use App\Models\CustomerProfile;
use App\Models\CustomerTimeline;
use App\Models\TierConfig;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = $this->seedUsers();
        $this->seedTierConfig($users['admin']);
        $venues = $this->seedVenues();
        $this->seedCustomers($users, $venues);
    }

    private function seedUsers(): array
    {
        return [
            'admin' => User::updateOrCreate(
                ['email' => 'admin@mycskh.test'],
                [
                    'name' => 'Admin CSKH',
                    'initials' => 'AD',
                    'password' => Hash::make('password'),
                    'role' => 'admin',
                ]
            ),
            'manager' => User::updateOrCreate(
                ['email' => 'manager@mycskh.test'],
                [
                    'name' => 'Quan ly CSKH',
                    'initials' => 'QL',
                    'password' => Hash::make('password'),
                    'role' => 'manager',
                ]
            ),
            'thao' => User::updateOrCreate(
                ['email' => 'thao@mycskh.test'],
                [
                    'name' => 'Tran Thu Ha',
                    'initials' => 'TH',
                    'password' => Hash::make('password'),
                    'role' => 'cskh',
                ]
            ),
            'giang' => User::updateOrCreate(
                ['email' => 'giang@mycskh.test'],
                [
                    'name' => 'Hoang Gia Han',
                    'initials' => 'HG',
                    'password' => Hash::make('password'),
                    'role' => 'cskh',
                ]
            ),
        ];
    }

    private function seedTierConfig(User $admin): void
    {
        TierConfig::query()->update(['is_active' => false]);

        TierConfig::updateOrCreate(
            ['id' => 1],
            [
                'average_bill_weight' => 0.001,
                'order_count_weight' => 50,
                'lifetime_weight' => 100,
                'recency_weight' => 20,
                'silver_threshold' => 500,
                'gold_threshold' => 1500,
                'platinum_threshold' => 3000,
                'diamond_threshold' => 4500,
                'is_active' => true,
                'created_by' => $admin->id,
            ]
        );
    }

    private function seedVenues(): array
    {
        $items = [
            ['name' => 'Maison Dining', 'type' => 'fine_dining', 'area' => 'Quan 1'],
            ['name' => 'Sora Sushi', 'type' => 'japanese', 'area' => 'Quan 1'],
            ['name' => 'The Garden Table', 'type' => 'brunch', 'area' => 'Thu Duc'],
            ['name' => 'Ocean House', 'type' => 'seafood', 'area' => 'Quan 2'],
            ['name' => 'Saigon Grill', 'type' => 'grill', 'area' => 'Quan 3'],
            ['name' => 'Lotus Room', 'type' => 'vietnamese', 'area' => 'Quan 3'],
            ['name' => 'Lumi Bar', 'type' => 'bar', 'area' => 'Binh Thanh'],
            ['name' => 'Family Hotpot', 'type' => 'hotpot', 'area' => 'Phu Nhuan'],
        ];

        $venues = [];

        foreach ($items as $item) {
            $venues[$item['name']] = Venue::updateOrCreate(
                ['name' => $item['name']],
                [
                    'type' => $item['type'],
                    'area' => $item['area'],
                    'is_active' => true,
                ]
            );
        }

        return $venues;
    }

    private function seedCustomers(array $users, array $venues): void
    {
        $targetPhones = collect($this->customerSeedData())->pluck('phone')->all();
        $legacySamplePhones = ['0908123456', '0933555777', '0977001122', '0988666999'];

        Customer::query()
            ->whereIn('phone', $legacySamplePhones)
            ->whereNotIn('phone', $targetPhones)
            ->get()
            ->each(fn (Customer $customer) => $customer->delete());

        foreach ($this->customerSeedData() as $index => $data) {
            $customer = Customer::updateOrCreate(
                ['phone' => $data['phone']],
                [
                    'name' => $data['name'],
                    'email' => $data['email'] ?? null,
                    'status' => 'active',
                ]
            );

            $customer->preferenceTags()->delete();
            $customer->bookings()->delete();
            $customer->timelines()->delete();
            $customer->insights()->delete();

            $profile = array_merge(
                $this->analysisProfileFromBookings($data['bookings'], $venues),
                $data['profile']
            );

            CustomerProfile::updateOrCreate(
                ['customer_id' => $customer->id],
                $profile
            );

            $metric = $data['metric'];
            $metric['frequency_at'] = $metric['frequency_at'] ?? $metric['last_order_at'];

            CustomerMetric::updateOrCreate(
                ['customer_id' => $customer->id],
                $metric
            );

            [$confirmation, $personalization, $experienceCheck, $nurturing, $insightUpdate] = $data['process'];
            $insightUpdate = count($data['insights']);

            CustomerProcessTracking::updateOrCreate(
                ['customer_id' => $customer->id],
                [
                    'confirmation_count' => $confirmation,
                    'last_confirmation_at' => $data['metric']['last_order_at'].' 10:00:00',
                    'personalization_count' => $personalization,
                    'last_personalization_at' => $data['metric']['last_order_at'].' 10:15:00',
                    'experience_check_count' => $experienceCheck,
                    'last_experience_check_at' => $data['metric']['last_order_at'].' 21:30:00',
                    'nurturing_count' => $nurturing,
                    'last_nurturing_at' => Carbon::parse($data['metric']['last_order_at'])->addDays(7),
                    'insight_update_count' => $insightUpdate,
                    'last_insight_update_at' => Carbon::parse($data['metric']['last_order_at'])->addDay(),
                ]
            );

            [$chatResponse, $rebooking, $positiveFeedback, $proactiveContact, $returnUsage, $referral] = $data['outcome'];

            CustomerOutcome::updateOrCreate(
                ['customer_id' => $customer->id],
                [
                    'chat_response_count' => $chatResponse,
                    'last_chat_response_at' => $data['metric']['last_order_at'].' 11:00:00',
                    'rebooking_count' => $rebooking,
                    'last_rebooking_at' => $data['metric']['last_order_at'].' 11:10:00',
                    'positive_feedback_count' => $positiveFeedback,
                    'last_positive_feedback_at' => $data['metric']['last_order_at'].' 21:45:00',
                    'proactive_contact_count' => $proactiveContact,
                    'last_proactive_contact_at' => Carbon::parse($data['metric']['last_order_at'])->addDays(10),
                    'return_usage_count' => $returnUsage,
                    'last_return_usage_at' => $data['metric']['last_order_at'].' 18:00:00',
                    'referral_count' => $referral,
                    'last_referral_at' => Carbon::parse($data['metric']['last_order_at'])->addDays(3),
                ]
            );

            $this->syncPreferenceTags($customer, $data['tags']);
            $this->seedBookings($customer, $users, $venues, $data['bookings'], $index);
            $this->seedInsights($customer, $users, $data['insights']);
        }

        CustomerTimeline::updateOrCreate(
            [
                'customer_id' => Customer::where('phone', '0912345678')->value('id'),
                'event_at' => Carbon::parse('2026-03-28 09:30:00'),
                'type' => 'care',
                'action' => 'Manager review VIP profile',
            ],
            [
                'user_id' => $users['manager']->id,
                'details' => 'Kiem tra lai ho so Nguyen Van An truoc buoi tiep theo.',
                'metadata' => ['priority' => 'high'],
            ]
        );
    }

    private function syncPreferenceTags(Customer $customer, array $tags): void
    {
        foreach ($tags as $type => $values) {
            foreach ($values as $value) {
                CustomerPreferenceTag::updateOrCreate(
                    [
                        'customer_id' => $customer->id,
                        'tag_type' => $type,
                        'tag_value' => $value,
                    ],
                    []
                );
            }
        }
    }

    private function seedBookings(Customer $customer, array $users, array $venues, array $bookings, int $index): void
    {
        foreach ($bookings as $bookingIndex => $item) {
            $createdAt = Carbon::parse($item['booking_date'].' '.($item['booking_time'] ?? '10:00'))
                ->subDays($item['advance_days'] ?? (2 + (($index + $bookingIndex) % 6)))
                ->setTime(10, 0);

            $booking = Booking::updateOrCreate(
                [
                    'customer_id' => $customer->id,
                    'booking_date' => $item['booking_date'],
                    'booking_time' => $item['booking_time'],
                    'venue_id' => $venues[$item['venue']]->id,
                ],
                [
                    'guests' => $item['guests'],
                    'amount' => $item['amount'],
                    'status' => $item['status'],
                    'notes' => 'Du lieu mau cho CSKH.',
                    'customer_request' => 'Uu tien dung insight da ghi nhan trong profile.',
                    'consultant_advice' => 'Goi y ban va khung gio phu hop.',
                    'working_note' => 'Nhan vien phu trach: '.($index % 2 === 0 ? $users['thao']->initials : $users['giang']->initials),
                ]
            );

            $booking->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();

            BookingCskhAction::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'sent_confirmation' => true,
                    'sent_menu_info' => true,
                    'provided_recommendation' => $bookingIndex !== 1,
                    'personalized_opening' => true,
                    'introduced_role' => true,
                    'asked_beyond_booking' => ($customer->metric->relationship_stage ?? 1) >= 4,
                    'set_expectation' => true,
                ]
            );

            BookingOutcome::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'positive_feedback' => $booking->status === 'completed',
                    'recognized_as_assistant' => ($customer->metric->relationship_stage ?? 1) >= 4,
                    'customer_initiated_contact' => ($customer->metric->relationship_stage ?? 1) >= 5,
                    'repeat_booking' => $bookingIndex > 0 && $booking->status === 'completed',
                    'referred_others' => ($customer->metric->referral_count ?? 0) > 0,
                    'became_advocate' => ($customer->metric->tier ?? 'silver') === 'diamond',
                ]
            );

            CustomerTimeline::updateOrCreate(
                [
                    'customer_id' => $customer->id,
                    'event_at' => Carbon::parse($booking->booking_date)->setTimeFromTimeString($booking->booking_time ?? '18:00:00'),
                    'type' => 'booking',
                    'action' => 'Tao booking '.$venues[$item['venue']]->name,
                ],
                [
                    'user_id' => $index % 2 === 0 ? $users['thao']->id : $users['giang']->id,
                    'details' => 'Booking '.$venues[$item['venue']]->name.' cho '.$booking->guests.' khach.',
                    'metadata' => [
                        'booking_id' => $booking->id,
                        'status' => $booking->status,
                        'amount' => $booking->amount,
                    ],
                ]
            );
        }
    }

    private function analysisProfileFromBookings(array $bookings, array $venues): array
    {
        $validBookings = collect($bookings)
            ->filter(fn (array $booking) => ! in_array($booking['status'] ?? null, ['cancelled', 'no_show'], true))
            ->values();

        if ($validBookings->isEmpty()) {
            return [];
        }

        $timePreference = $validBookings
            ->map(fn (array $booking) => $this->timeSlotLabel((int) Carbon::parse($booking['booking_time'])->format('H')))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->keys()
            ->first();

        $averageGuests = (int) round($validBookings->avg('guests'));
        $averageAdvanceDays = (int) round($validBookings->avg(fn (array $booking) => $booking['advance_days'] ?? 0));

        return [
            'time_preference' => $timePreference,
            'venue_types' => $validBookings
                ->map(fn (array $booking) => $venues[$booking['venue']]?->type)
                ->filter()
                ->unique()
                ->values()
                ->all(),
            'group_size' => $averageGuests > 0 ? $averageGuests.' nguoi' : null,
            'advance_booking' => $averageAdvanceDays > 0 ? $averageAdvanceDays.' ngay' : 'Trong ngay',
        ];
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

    private function seedInsights(Customer $customer, array $users, array $insights): void
    {
        foreach ($insights as $index => $item) {
            $recordedAt = Carbon::parse($item['recorded_at']);

            $insight = CustomerInsight::updateOrCreate(
                [
                    'customer_id' => $customer->id,
                    'recorded_at' => $recordedAt,
                    'source' => $item['source'],
                ],
                [
                    'recorded_by' => $index % 2 === 0 ? $users['thao']->id : $users['giang']->id,
                    'relationship_stage' => $item['relationship_stage'],
                ]
            );

            foreach ($item['tags'] as $type => $values) {
                foreach ($values as $value) {
                    CustomerInsightTag::updateOrCreate(
                        [
                            'insight_id' => $insight->id,
                            'tag_type' => $type,
                            'tag_value' => $value,
                        ],
                        []
                    );
                }
            }

            CustomerTimeline::updateOrCreate(
                [
                    'customer_id' => $customer->id,
                    'event_at' => $recordedAt,
                    'type' => 'insight',
                    'action' => 'Cap nhat insight khach hang',
                ],
                [
                    'user_id' => $index % 2 === 0 ? $users['thao']->id : $users['giang']->id,
                    'details' => 'Bo sung insight tu nguon '.$item['source'].'.',
                    'metadata' => [
                        'source' => $item['source'],
                        'relationship_stage' => $item['relationship_stage'],
                    ],
                ]
            );
        }
    }

    private function customerSeedData(): array
    {
        return [
            [
                'name' => 'Nguyễn Văn An',
                'phone' => '0912345678',
                'email' => 'an.nguyen@fpt.example',
                'profile' => [
                    'birthday' => '1985-05-15',
                    'gender' => 'male',
                    'occupation' => 'Quản lý Marketing',
                    'company' => 'FPT Corporation',
                    'area' => 'Quận 2, TP.HCM',
                    'behavior_group' => 'Foodie',
                    'device' => 'Samsung',
                ],
                'metric' => [
                    'order_count' => 28,
                    'credit' => 4850,
                    'average_bill' => 2500000,
                    'frequency' => 4,
                    'first_order_at' => '2024-01-20',
                    'last_order_at' => '2026-03-25',
                    'tier' => 'diamond',
                    'relationship_stage' => 6,
                    'interaction_count' => 31,
                    'cancel_rate' => 3.50,
                    'return_rate' => 78.00,
                    'referral_count' => 8,
                ],
                'tags' => [
                    'preferred_vibe' => ['Chill', 'Check-in đẹp'],
                    'favorite_food' => ['Bò bít tết'],
                    'must_have' => ['Đậu ô tô', 'Trung tâm'],
                    'pain_point' => ['Chỗ không đẹp như ảnh'],
                    'booking_for' => ['Công ty'],
                ],
                'process' => [28, 24, 22, 18, 15],
                'outcome' => [26, 28, 25, 12, 27, 8],
                'bookings' => [
                    ['booking_date' => '2026-01-18', 'booking_time' => '19:00', 'venue' => 'Maison Dining', 'guests' => 4, 'amount' => 9200000, 'status' => 'completed', 'advance_days' => 5],
                    ['booking_date' => '2026-02-27', 'booking_time' => '18:30', 'venue' => 'Sora Sushi', 'guests' => 2, 'amount' => 4800000, 'status' => 'completed', 'advance_days' => 3],
                    ['booking_date' => '2026-03-25', 'booking_time' => '20:00', 'venue' => 'Maison Dining', 'guests' => 6, 'amount' => 11200000, 'status' => 'completed', 'advance_days' => 7],
                ],
                'insights' => [
                    [
                        'recorded_at' => '2026-03-25 11:00:00',
                        'source' => 'booking',
                        'relationship_stage' => 6,
                        'tags' => [
                            'personality' => ['decisive', 'calm', 'detail oriented'],
                            'interest' => ['wine', 'business', 'travel'],
                            'delighter' => ['reserved table ready', 'staff remembers wine preference'],
                            'concern' => ['waiting at reception'],
                            'remember' => ['prefers VIP room', 'hates noisy areas'],
                        ],
                    ],
                    [
                        'recorded_at' => '2026-03-26 11:00:00',
                        'source' => 'experience_feedback',
                        'relationship_stage' => 6,
                        'tags' => [
                            'personality' => ['loyal', 'direct feedback'],
                            'interest' => ['private dinner', 'japanese food'],
                            'delighter' => ['manager greeting', 'quick billing'],
                            'concern' => ['parking delay'],
                            'remember' => ['send parking instruction before arrival'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Trần Thị Bình',
                'phone' => '0923456789',
                'email' => 'binh.tran@tgc.example',
                'profile' => [
                    'birthday' => '1990-08-20',
                    'gender' => 'female',
                    'occupation' => 'Trưởng phòng Nhân sự',
                    'company' => 'TGC Group',
                    'area' => 'Quận 1, TP.HCM',
                    'behavior_group' => 'Business dining',
                    'device' => 'iPhone',
                ],
                'metric' => [
                    'order_count' => 18,
                    'credit' => 3420,
                    'average_bill' => 1800000,
                    'frequency' => 3,
                    'first_order_at' => '2024-08-05',
                    'last_order_at' => '2026-03-28',
                    'tier' => 'platinum',
                    'relationship_stage' => 5,
                    'interaction_count' => 19,
                    'cancel_rate' => 5.00,
                    'return_rate' => 62.00,
                    'referral_count' => 4,
                ],
                'tags' => [
                    'preferred_vibe' => ['Sang trọng', 'Yên tĩnh'],
                    'favorite_food' => ['Sushi', 'Hải sản'],
                    'must_have' => ['Phòng riêng'],
                    'pain_point' => ['Phản hồi chậm'],
                    'booking_for' => ['Đối tác'],
                ],
                'process' => [18, 16, 15, 10, 12],
                'outcome' => [17, 17, 16, 8, 17, 4],
                'bookings' => [
                    ['booking_date' => '2026-01-09', 'booking_time' => '12:30', 'venue' => 'The Garden Table', 'guests' => 5, 'amount' => 3200000, 'status' => 'completed'],
                    ['booking_date' => '2026-02-14', 'booking_time' => '19:30', 'venue' => 'Ocean House', 'guests' => 4, 'amount' => 5400000, 'status' => 'completed'],
                    ['booking_date' => '2026-03-28', 'booking_time' => '18:45', 'venue' => 'Maison Dining', 'guests' => 3, 'amount' => 3900000, 'status' => 'completed'],
                ],
                'insights' => [],
            ],
            [
                'name' => 'Lê Minh Cường',
                'phone' => '0934567890',
                'email' => 'cuong.le@northstar.example',
                'profile' => [
                    'birthday' => '1985-07-21',
                    'gender' => 'male',
                    'occupation' => 'Sales Director',
                    'company' => 'Northstar Tech',
                    'area' => 'Quận 3',
                    'behavior_group' => 'Business meeting',
                    'device' => 'iPhone',
                ],
                'metric' => [
                    'order_count' => 12,
                    'credit' => 2180,
                    'average_bill' => 1200000,
                    'frequency' => 2,
                    'first_order_at' => '2025-02-02',
                    'last_order_at' => '2026-04-01',
                    'tier' => 'gold',
                    'relationship_stage' => 4,
                    'interaction_count' => 13,
                    'cancel_rate' => 8.00,
                    'return_rate' => 48.00,
                    'referral_count' => 2,
                ],
                'tags' => [
                    'preferred_vibe' => ['Hiệu quả', 'Yên tĩnh'],
                    'favorite_food' => ['Món Việt', 'Grill'],
                    'must_have' => ['Hỗ trợ hóa đơn'],
                    'pain_point' => ['Setup bàn trễ'],
                    'booking_for' => ['Khách hàng'],
                ],
                'process' => [12, 10, 8, 5, 7],
                'outcome' => [11, 11, 10, 3, 11, 2],
                'bookings' => [
                    ['booking_date' => '2026-01-22', 'booking_time' => '18:00', 'venue' => 'Saigon Grill', 'guests' => 6, 'amount' => 3800000, 'status' => 'completed'],
                    ['booking_date' => '2026-04-01', 'booking_time' => '18:00', 'venue' => 'Lotus Room', 'guests' => 8, 'amount' => 6200000, 'status' => 'completed'],
                ],
                'insights' => [],
            ],
            [
                'name' => 'Phạm Thu Hà',
                'phone' => '0945678901',
                'email' => 'ha.pham@creator.example',
                'profile' => [
                    'birthday' => '1996-01-30',
                    'gender' => 'female',
                    'occupation' => 'Content Creator',
                    'company' => 'Freelance',
                    'area' => 'Bình Thạnh',
                    'behavior_group' => 'Experience seeker',
                    'device' => 'iPhone',
                ],
                'metric' => [
                    'order_count' => 8,
                    'credit' => 1650,
                    'average_bill' => 850000,
                    'frequency' => 2,
                    'first_order_at' => '2025-09-14',
                    'last_order_at' => '2026-03-30',
                    'tier' => 'gold',
                    'relationship_stage' => 3,
                    'interaction_count' => 7,
                    'cancel_rate' => 0,
                    'return_rate' => 28.00,
                    'referral_count' => 1,
                ],
                'tags' => [
                    'preferred_vibe' => ['Trendy', 'Check-in đẹp'],
                    'favorite_food' => ['Dessert', 'Cocktail'],
                    'must_have' => ['Ánh sáng tốt'],
                    'pain_point' => ['Nhân viên hối bàn'],
                    'booking_for' => ['Bạn bè'],
                ],
                'process' => [8, 5, 4, 2, 3],
                'outcome' => [6, 7, 5, 1, 7, 1],
                'bookings' => [
                    ['booking_date' => '2026-02-17', 'booking_time' => '20:30', 'venue' => 'Lumi Bar', 'guests' => 2, 'amount' => 1600000, 'status' => 'completed'],
                    ['booking_date' => '2026-03-30', 'booking_time' => '20:00', 'venue' => 'Lumi Bar', 'guests' => 2, 'amount' => 1800000, 'status' => 'completed'],
                ],
                'insights' => [],
            ],
            [
                'name' => 'Hoàng Văn Đức',
                'phone' => '0956789012',
                'email' => 'duc.hoang@finhub.example',
                'profile' => [
                    'birthday' => '1990-05-18',
                    'gender' => 'male',
                    'occupation' => 'Product Manager',
                    'company' => 'Finhub',
                    'area' => 'Phú Nhuận',
                    'behavior_group' => 'Family weekend',
                    'device' => 'Android',
                ],
                'metric' => [
                    'order_count' => 5,
                    'credit' => 980,
                    'average_bill' => 650000,
                    'frequency' => 1,
                    'first_order_at' => '2025-04-06',
                    'last_order_at' => '2026-03-15',
                    'tier' => 'silver',
                    'relationship_stage' => 2,
                    'interaction_count' => 11,
                    'cancel_rate' => 4.00,
                    'return_rate' => 45.00,
                    'referral_count' => 0,
                ],
                'tags' => [
                    'preferred_vibe' => ['Gia đình', 'Thoải mái'],
                    'favorite_food' => ['Hotpot', 'BBQ'],
                    'must_have' => ['Ghế trẻ em'],
                    'pain_point' => ['Nhạc quá lớn'],
                    'booking_for' => ['Gia đình'],
                ],
                'process' => [5, 3, 2, 1, 2],
                'outcome' => [3, 4, 3, 0, 4, 0],
                'bookings' => [
                    ['booking_date' => '2026-02-01', 'booking_time' => '18:30', 'venue' => 'Family Hotpot', 'guests' => 5, 'amount' => 2600000, 'status' => 'completed'],
                    ['booking_date' => '2026-03-15', 'booking_time' => '18:00', 'venue' => 'Family Hotpot', 'guests' => 4, 'amount' => 2100000, 'status' => 'completed'],
                ],
                'insights' => [],
            ],
            [
                'name' => 'Vũ Thị Lan',
                'phone' => '0967890123',
                'email' => 'lan.vu@home.example',
                'profile' => [
                    'birthday' => '1994-09-11',
                    'gender' => 'female',
                    'occupation' => 'Kế toán',
                    'company' => 'Lan Home',
                    'area' => 'Quận 7',
                    'behavior_group' => 'New customer',
                    'device' => 'Android',
                ],
                'metric' => [
                    'order_count' => 3,
                    'credit' => 520,
                    'average_bill' => 450000,
                    'frequency' => 1,
                    'first_order_at' => '2026-02-20',
                    'last_order_at' => '2026-03-20',
                    'tier' => 'silver',
                    'relationship_stage' => 1,
                    'interaction_count' => 4,
                    'cancel_rate' => 0,
                    'return_rate' => 20,
                    'referral_count' => 0,
                ],
                'tags' => [
                    'preferred_vibe' => ['Ấm cúng'],
                    'favorite_food' => ['Món Việt'],
                    'must_have' => ['Giá hợp lý'],
                    'pain_point' => ['Chưa rõ sở thích'],
                    'booking_for' => ['Gia đình'],
                ],
                'process' => [3, 2, 1, 0, 1],
                'outcome' => [2, 2, 1, 0, 2, 0],
                'bookings' => [
                    ['booking_date' => '2026-03-20', 'booking_time' => '19:00', 'venue' => 'Lotus Room', 'guests' => 3, 'amount' => 1350000, 'status' => 'completed'],
                ],
                'insights' => [],
            ],
            [
                'name' => 'Đặng Quốc Huy',
                'phone' => '0978901234',
                'email' => 'huy.dang@buildtech.example',
                'profile' => [
                    'birthday' => '1989-12-02',
                    'gender' => 'male',
                    'occupation' => 'Kỹ sư',
                    'company' => 'BuildTech',
                    'area' => 'Thủ Đức',
                    'behavior_group' => 'Business casual',
                    'device' => 'iPhone',
                ],
                'metric' => [
                    'order_count' => 9,
                    'credit' => 460,
                    'average_bill' => 720000,
                    'frequency' => 1,
                    'first_order_at' => '2025-06-12',
                    'last_order_at' => '2026-03-18',
                    'tier' => 'silver',
                    'relationship_stage' => 2,
                    'interaction_count' => 9,
                    'cancel_rate' => 6,
                    'return_rate' => 36,
                    'referral_count' => 1,
                ],
                'tags' => [
                    'preferred_vibe' => ['Gọn gàng', 'Yên tĩnh'],
                    'favorite_food' => ['Grill'],
                    'must_have' => ['Có chỗ đậu xe'],
                    'pain_point' => ['Chờ món lâu'],
                    'booking_for' => ['Đồng nghiệp'],
                ],
                'process' => [7, 4, 3, 2, 2],
                'outcome' => [4, 5, 4, 1, 5, 1],
                'bookings' => [
                    ['booking_date' => '2026-03-18', 'booking_time' => '18:30', 'venue' => 'Saigon Grill', 'guests' => 4, 'amount' => 2800000, 'status' => 'completed'],
                ],
                'insights' => [],
            ],
            [
                'name' => 'Ngô Mai Anh',
                'phone' => '0989012345',
                'email' => 'anh.ngo@studioa.example',
                'profile' => [
                    'birthday' => '1997-04-28',
                    'gender' => 'female',
                    'occupation' => 'Designer',
                    'company' => 'Studio A',
                    'area' => 'Quận 1',
                    'behavior_group' => 'Check-in lover',
                    'device' => 'iPhone',
                ],
                'metric' => [
                    'order_count' => 6,
                    'credit' => 390,
                    'average_bill' => 780000,
                    'frequency' => 1,
                    'first_order_at' => '2025-10-10',
                    'last_order_at' => '2026-03-22',
                    'tier' => 'silver',
                    'relationship_stage' => 3,
                    'interaction_count' => 8,
                    'cancel_rate' => 0,
                    'return_rate' => 34,
                    'referral_count' => 1,
                ],
                'tags' => [
                    'preferred_vibe' => ['Đẹp', 'Có ánh sáng tự nhiên'],
                    'favorite_food' => ['Dessert'],
                    'must_have' => ['Góc chụp ảnh'],
                    'pain_point' => ['Bàn sát lối đi'],
                    'booking_for' => ['Bạn bè'],
                ],
                'process' => [6, 4, 4, 2, 2],
                'outcome' => [5, 4, 4, 2, 4, 1],
                'bookings' => [
                    ['booking_date' => '2026-03-22', 'booking_time' => '20:00', 'venue' => 'Lumi Bar', 'guests' => 2, 'amount' => 1560000, 'status' => 'completed'],
                ],
                'insights' => [],
            ],
            [
                'name' => 'Bùi Gia Khánh',
                'phone' => '0990123456',
                'email' => 'khanh.bui@khanhfoods.example',
                'profile' => [
                    'birthday' => '1983-03-09',
                    'gender' => 'male',
                    'occupation' => 'Chủ doanh nghiệp',
                    'company' => 'Khanh Foods',
                    'area' => 'Quận 2',
                    'behavior_group' => 'VIP potential',
                    'device' => 'Samsung',
                ],
                'metric' => [
                    'order_count' => 14,
                    'credit' => 480,
                    'average_bill' => 1500000,
                    'frequency' => 2,
                    'first_order_at' => '2024-12-12',
                    'last_order_at' => '2026-03-27',
                    'tier' => 'gold',
                    'relationship_stage' => 4,
                    'interaction_count' => 16,
                    'cancel_rate' => 2,
                    'return_rate' => 52,
                    'referral_count' => 3,
                ],
                'tags' => [
                    'preferred_vibe' => ['Riêng tư', 'Cao cấp'],
                    'favorite_food' => ['Hải sản', 'Wine'],
                    'must_have' => ['Phòng riêng'],
                    'pain_point' => ['Không thích ồn'],
                    'booking_for' => ['Đối tác'],
                ],
                'process' => [14, 11, 9, 7, 6],
                'outcome' => [12, 13, 11, 5, 12, 3],
                'bookings' => [
                    ['booking_date' => '2026-03-27', 'booking_time' => '19:30', 'venue' => 'Ocean House', 'guests' => 5, 'amount' => 7500000, 'status' => 'completed'],
                ],
                'insights' => [],
            ],
            [
                'name' => 'Đỗ Thanh Tâm',
                'phone' => '0901234567',
                'email' => 'tam.do@academy.example',
                'profile' => [
                    'birthday' => '1991-06-19',
                    'gender' => 'female',
                    'occupation' => 'Giáo viên',
                    'company' => 'Tâm Academy',
                    'area' => 'Quận 3',
                    'behavior_group' => 'Family regular',
                    'device' => 'Android',
                ],
                'metric' => [
                    'order_count' => 7,
                    'credit' => 420,
                    'average_bill' => 930000,
                    'frequency' => 1,
                    'first_order_at' => '2025-05-08',
                    'last_order_at' => '2026-03-24',
                    'tier' => 'silver',
                    'relationship_stage' => 3,
                    'interaction_count' => 10,
                    'cancel_rate' => 3,
                    'return_rate' => 40,
                    'referral_count' => 1,
                ],
                'tags' => [
                    'preferred_vibe' => ['Ấm cúng', 'Gia đình'],
                    'favorite_food' => ['Hotpot'],
                    'must_have' => ['Không hút thuốc'],
                    'pain_point' => ['Khó đặt cuối tuần'],
                    'booking_for' => ['Gia đình'],
                ],
                'process' => [7, 5, 4, 3, 3],
                'outcome' => [6, 5, 5, 2, 5, 1],
                'bookings' => [
                    ['booking_date' => '2026-03-24', 'booking_time' => '18:00', 'venue' => 'Family Hotpot', 'guests' => 4, 'amount' => 3720000, 'status' => 'completed'],
                ],
                'insights' => [],
            ],
        ];
    }
}
