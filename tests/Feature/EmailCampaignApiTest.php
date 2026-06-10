<?php

namespace Tests\Feature;

use App\Jobs\DispatchEmailCampaignJob;
use App\Jobs\SendCampaignEmailJob;
use App\Models\Customer;
use App\Models\EmailCampaign;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EmailCampaignApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_create_email_campaign_queues_dispatch_job_without_blocking_request(): void
    {
        Queue::fake();

        $response = $this->postJson('/api/v1/email-campaigns', [
            'name' => 'Monthly CSKH',
            'targetRank' => 'diamond',
            'frequency' => 'monthly',
            'sendTime' => '09:00',
            'channel' => 'email',
            'subject' => 'Xin chao {name}',
            'message' => 'Khach hang hang {rank}',
            'isActive' => true,
            'dispatchNow' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.targetRank', 'diamond')
            ->assertJsonPath('data.frequency', 'monthly')
            ->assertJsonPath('data.sendTime', '09:00')
            ->assertJsonPath('data.channel', 'email')
            ->assertJsonPath('data.rankContents.silver.subject', 'Xin chao {name}')
            ->assertJsonPath('data.rankContents.silver.message', 'Khach hang hang {rank}')
            ->assertJsonPath('data.rankContents.gold.message', 'Khach hang hang {rank}')
            ->assertJsonPath('data.rankContents.platinum.message', 'Khach hang hang {rank}')
            ->assertJsonPath('data.rankContents.diamond.message', 'Khach hang hang {rank}')
            ->assertJsonPath('data.status', 'queued')
            ->assertJsonPath('data.stats.total', 0);

        $this->assertDatabaseHas('email_campaigns', [
            'id' => $response->json('data.id'),
            'target_rank' => 'diamond',
            'channel' => 'email',
            'status' => 'queued',
        ]);

        Queue::assertPushedOn('emails', DispatchEmailCampaignJob::class);
    }

    public function test_show_email_campaign_returns_content_grouped_by_every_rank(): void
    {
        $campaign = EmailCampaign::create([
            'name' => 'All ranks',
            'target_rank' => 'all',
            'frequency' => 'monthly',
            'send_time' => '09:00',
            'channel' => 'email',
            'subject' => 'Xin chao {name}',
            'message' => 'Hang hien tai la {rank}',
            'status' => 'draft',
            'is_active' => true,
        ]);

        $this->getJson("/api/v1/email-campaigns/{$campaign->id}")
            ->assertOk()
            ->assertJsonPath('data.subject', 'Xin chao {name}')
            ->assertJsonPath('data.message', 'Hang hien tai la {rank}')
            ->assertJsonPath('data.rankContents.silver.message', 'Hang hien tai la {rank}')
            ->assertJsonPath('data.rankContents.gold.message', 'Hang hien tai la {rank}')
            ->assertJsonPath('data.rankContents.platinum.message', 'Hang hien tai la {rank}')
            ->assertJsonPath('data.rankContents.diamond.message', 'Hang hien tai la {rank}');
    }

    public function test_create_campaign_accepts_and_stores_all_rank_contents_at_once(): void
    {
        Queue::fake();

        $rankContents = [
            ['rank' => 'silver', 'subject' => 'Silver {name}', 'message' => 'Noi dung silver'],
            ['rank' => 'gold', 'subject' => 'Gold {name}', 'message' => 'Noi dung gold'],
            ['rank' => 'platinum', 'subject' => 'Platinum {name}', 'message' => 'Noi dung platinum'],
            ['rank' => 'diamond', 'subject' => 'Diamond {name}', 'message' => 'Noi dung diamond'],
        ];

        $response = $this->postJson('/api/v1/email-campaigns', [
            'name' => 'All rank contents',
            'rankContents' => $rankContents,
            'frequency' => 'monthly',
            'sendTime' => '09:00',
            'channel' => 'email',
            'isActive' => true,
            'dispatchNow' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.targetRank', 'all')
            ->assertJsonPath('data.rankContents.silver.subject', 'Silver {name}')
            ->assertJsonPath('data.rankContents.gold.message', 'Noi dung gold')
            ->assertJsonPath('data.rankContents.platinum.message', 'Noi dung platinum')
            ->assertJsonPath('data.rankContents.diamond.subject', 'Diamond {name}');

        $campaign = EmailCampaign::query()->findOrFail($response->json('data.id'));

        $this->assertCount(4, $campaign->rank_contents);
        $this->assertSame('Noi dung diamond', $campaign->contentForRank('diamond')['message']);
        Queue::assertPushedOn('emails', DispatchEmailCampaignJob::class);
    }

    public function test_same_post_endpoint_updates_existing_campaign_when_id_is_provided(): void
    {
        Queue::fake();

        $campaign = EmailCampaign::create([
            'name' => 'Old config',
            'target_rank' => 'all',
            'frequency' => 'monthly',
            'send_time' => '08:00',
            'channel' => 'email',
            'subject' => 'Old subject',
            'message' => 'Old message',
            'status' => 'sent',
            'is_active' => true,
        ]);

        $campaign->recipients()->create([
            'customer_id' => 999999,
            'email' => 'old@example.test',
            'customer_name' => 'Old recipient',
            'rank' => 'silver',
            'status' => 'sent',
        ]);
        $campaignCountBefore = EmailCampaign::query()->count();

        $rankContents = [
            ['rank' => 'silver', 'subject' => 'New silver', 'message' => 'Silver message'],
            ['rank' => 'gold', 'subject' => 'New gold', 'message' => 'Gold message'],
            ['rank' => 'platinum', 'subject' => 'New platinum', 'message' => 'Platinum message'],
            ['rank' => 'diamond', 'subject' => 'New diamond', 'message' => 'Diamond message'],
        ];

        $this->postJson('/api/v1/email-campaigns', [
            'id' => $campaign->id,
            'name' => 'Updated config',
            'frequency' => 'weekly',
            'sendTime' => '10:30',
            'channel' => 'email',
            'rankContents' => $rankContents,
            'isActive' => true,
            'dispatchNow' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $campaign->id)
            ->assertJsonPath('data.name', 'Updated config')
            ->assertJsonPath('data.frequency', 'weekly')
            ->assertJsonPath('data.sendTime', '10:30')
            ->assertJsonPath('data.rankContents.diamond.message', 'Diamond message')
            ->assertJsonPath('data.status', 'queued')
            ->assertJsonPath('data.stats.total', 0);

        $this->assertSame($campaignCountBefore, EmailCampaign::query()->count());
        $this->assertDatabaseMissing('email_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'email' => 'old@example.test',
        ]);
        Queue::assertPushedOn('emails', DispatchEmailCampaignJob::class);
    }

    public function test_dispatch_job_chunks_customers_and_queues_recipient_jobs(): void
    {
        Queue::fake([SendCampaignEmailJob::class]);

        $customer = Customer::create([
            'name' => 'Email Customer',
            'phone' => '088'.random_int(1000000, 9999999),
            'email' => 'email.customer@example.test',
            'status' => 'active',
        ]);

        $customer->metric()->create([
            'tier' => 'diamond',
            'credit' => 5000,
            'average_bill' => 1000000,
            'frequency' => 1,
            'relationship_stage' => 6,
            'interaction_count' => 1,
        ]);

        $campaign = EmailCampaign::create([
            'target_rank' => 'diamond',
            'frequency' => 'monthly',
            'channel' => 'email',
            'subject' => 'Xin chao {name}',
            'message' => 'Rank {rank}',
            'status' => 'queued',
            'is_active' => true,
        ]);

        (new DispatchEmailCampaignJob($campaign->id))->handle(app(\App\Services\EmailCampaignService::class));

        $this->assertDatabaseHas('email_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'customer_id' => $customer->id,
            'email' => 'email.customer@example.test',
            'rank' => 'diamond',
            'status' => 'queued',
        ]);

        Queue::assertPushedOn('emails', SendCampaignEmailJob::class);
    }

    public function test_retry_failed_email_campaign_recipients(): void
    {
        Queue::fake();

        $campaign = EmailCampaign::create([
            'target_rank' => 'all',
            'frequency' => 'monthly',
            'channel' => 'email',
            'subject' => 'Retry',
            'message' => 'Retry message',
            'status' => 'partial_failed',
            'is_active' => true,
        ]);

        $recipient = $campaign->recipients()->create([
            'customer_id' => 1,
            'email' => 'retry@example.test',
            'customer_name' => 'Retry Customer',
            'rank' => 'gold',
            'status' => 'failed',
            'attempts' => 5,
            'failed_at' => now(),
            'last_error' => 'SMTP timeout',
        ]);

        $this->postJson("/api/v1/email-campaigns/{$campaign->id}/retry")
            ->assertOk()
            ->assertJsonPath('data.status', 'queued');

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $recipient->id,
            'status' => 'queued',
            'last_error' => null,
        ]);

        Queue::assertPushedOn('emails', SendCampaignEmailJob::class);
    }
}
