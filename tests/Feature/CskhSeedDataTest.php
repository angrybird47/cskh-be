<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CskhSeedDataTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seed_data_matches_figma_customer_list_order_and_values(): void
    {
        $this->seed();
        $this->keepOnlySeedCustomersForAssertion();

        $response = $this->getJson('/api/v1/customers?per_page=10')
            ->assertOk()
            ->assertJsonPath('meta.total', 10);

        $rows = $response->json('data');

        $expected = [
            ['Nguyễn Văn An', '0912345678', 'diamond', 6, 4850, 2500000, 4, '25/03/2026'],
            ['Trần Thị Bình', '0923456789', 'platinum', 5, 3420, 1800000, 3, '28/03/2026'],
            ['Lê Minh Cường', '0934567890', 'gold', 4, 2180, 1200000, 2, '01/04/2026'],
            ['Phạm Thu Hà', '0945678901', 'gold', 3, 1650, 850000, 2, '30/03/2026'],
            ['Hoàng Văn Đức', '0956789012', 'silver', 2, 980, 650000, 1, '15/03/2026'],
            ['Vũ Thị Lan', '0967890123', 'silver', 1, 520, 450000, 1, '20/03/2026'],
        ];

        foreach ($expected as $index => [$name, $phone, $tier, $stage, $credit, $aov, $frequency, $lastOrder]) {
            $this->assertSame($name, $rows[$index]['name']);
            $this->assertSame($phone, $rows[$index]['phone']);
            $this->assertSame($tier, $rows[$index]['tier']);
            $this->assertSame($stage, $rows[$index]['interactionStage']);
            $this->assertSame($credit, (int) $rows[$index]['credit']);
            $this->assertSame($aov, (int) $rows[$index]['averageBill']);
            $this->assertSame($frequency, $rows[$index]['frequency']);
            $this->assertSame($lastOrder, $rows[$index]['frequencyAt']);
            $this->assertSame($lastOrder, $rows[$index]['lastOrder']);
        }
    }

    public function test_seed_data_supports_all_four_figma_screens(): void
    {
        $this->seed();
        $this->keepOnlySeedCustomersForAssertion();

        $customerId = $this->getJson('/api/v1/customers?search=0912345678')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Nguyễn Văn An')
            ->json('data.0.id');

        $this->getJson('/api/v1/tgc-credit-config')
            ->assertOk()
            ->assertJsonPath('data.averageBillWeight', 0.001)
            ->assertJsonPath('data.diamondThreshold', 4500);

        $this->getJson("/api/v1/customers/{$customerId}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Nguyễn Văn An')
            ->assertJsonPath('data.email', 'an.nguyen@fpt.example')
            ->assertJsonPath('data.behaviorGroup', 'Foodie')
            ->assertJsonPath('data.timePreference', 'Buoi toi')
            ->assertJsonPath('data.venueTypes.0', 'fine_dining')
            ->assertJsonPath('data.venueTypes.1', 'japanese')
            ->assertJsonPath('data.groupSize', '4 nguoi')
            ->assertJsonPath('data.advanceBooking', '5 ngay')
            ->assertJsonPath('data.credit', 4850)
            ->assertJsonPath('data.process.confirmationCount', 3)
            ->assertJsonPath('data.outcome.referralCount', 3)
            ->assertJsonPath('data.insightEntries.0.insights.remember.0', 'send parking instruction before arrival')
            ->assertJsonStructure([
                'data' => [
                    'recentBookings',
                    'timeline',
                    'insightEntries',
                    'bookingPurpose',
                    'preferredVibe',
                    'mustHaves',
                    'concerns',
                ],
            ]);

        foreach ($this->getJson('/api/v1/customers?per_page=10')->json('data') as $customer) {
            $detail = $this->getJson("/api/v1/customers/{$customer['id']}")
                ->assertOk()
                ->json('data');

            $this->assertNotEmpty($detail['email']);
            $this->assertNotEmpty($detail['timePreference']);
            $this->assertNotEmpty($detail['venueTypes']);
            $this->assertNotEmpty($detail['groupSize']);
            $this->assertNotEmpty($detail['advanceBooking']);
        }

        $this->getJson('/api/v1/insight-sources')
            ->assertOk()
            ->assertJsonPath('data.0.value', 'booking')
            ->assertJsonPath('data.1.value', 'experience_feedback')
            ->assertJsonPath('data.2.value', 'periodic_checkin')
            ->assertJsonPath('data.3.value', 'life_observation');
    }

    private function keepOnlySeedCustomersForAssertion(): void
    {
        Customer::query()
            ->whereNotIn('phone', [
                '0912345678',
                '0923456789',
                '0934567890',
                '0945678901',
                '0956789012',
                '0967890123',
                '0978901234',
                '0989012345',
                '0990123456',
                '0901234567',
            ])
            ->delete();
    }
}
