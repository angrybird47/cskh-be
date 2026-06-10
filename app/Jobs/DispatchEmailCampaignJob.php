<?php

namespace App\Jobs;

use App\Models\Customer;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Services\EmailCampaignService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DispatchEmailCampaignJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 600;

    public function __construct(private readonly int $campaignId)
    {
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(EmailCampaignService $service): void
    {
        $campaign = EmailCampaign::query()->find($this->campaignId);

        if (! $campaign || ! $campaign->is_active) {
            return;
        }

        $campaign->update([
            'status' => 'dispatching',
            'started_at' => $campaign->started_at ?? now(),
        ]);

        $query = Customer::query()
            ->select('customers.id', 'customers.name', 'customers.email', 'customer_metrics.tier')
            ->join('customer_metrics', 'customer_metrics.customer_id', '=', 'customers.id')
            ->whereNotNull('customers.email')
            ->where('customers.email', '<>', '')
            ->where('customers.status', 'active')
            ->orderBy('customers.id');

        $configuredRanks = collect($campaign->rank_contents)
            ->pluck('rank')
            ->filter()
            ->values()
            ->all();

        if ($configuredRanks !== []) {
            $query->whereIn('customer_metrics.tier', $configuredRanks);
        } elseif ($campaign->target_rank !== 'all') {
            $query->where('customer_metrics.tier', $campaign->target_rank);
        }

        $query->chunkById(500, function ($customers) use ($campaign) {
            foreach ($customers as $customer) {
                $recipient = EmailCampaignRecipient::query()->firstOrCreate(
                    [
                        'campaign_id' => $campaign->id,
                        'customer_id' => $customer->id,
                    ],
                    [
                        'email' => $customer->email,
                        'customer_name' => $customer->name,
                        'rank' => $customer->tier,
                        'status' => 'pending',
                    ]
                );

                if (in_array($recipient->status, ['sent', 'queued', 'sending'], true)) {
                    continue;
                }

                $recipient->update([
                    'email' => $customer->email,
                    'customer_name' => $customer->name,
                    'rank' => $customer->tier,
                    'status' => 'queued',
                    'queued_at' => now(),
                    'failed_at' => null,
                    'last_error' => null,
                ]);

                SendCampaignEmailJob::dispatch($recipient->id)->onQueue('emails');
            }
        }, 'customers.id', 'id');

        $service->markFinishedIfComplete($campaign->id);
    }
}
