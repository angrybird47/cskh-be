<?php

namespace App\Services;

use App\Jobs\DispatchEmailCampaignJob;
use App\Jobs\SendCampaignEmailJob;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use Illuminate\Support\Facades\DB;

class EmailCampaignService
{
    public function save(array $data): EmailCampaign
    {
        return DB::transaction(function () use ($data) {
            $rankContents = $data['rank_contents'] ?? null;
            $defaultContent = $rankContents[0] ?? [];
            $campaign = isset($data['id'])
                ? EmailCampaign::query()->findOrFail($data['id'])
                : new EmailCampaign();
            $isUpdating = $campaign->exists;

            $campaign->fill([
                'name' => $data['name'] ?? null,
                'target_rank' => $rankContents ? 'all' : ($data['target_rank'] ?? 'all'),
                'frequency' => $data['frequency'] ?? 'monthly',
                'send_time' => $data['send_time'] ?? null,
                'channel' => $data['channel'] ?? 'email',
                'subject' => $data['subject'] ?? $defaultContent['subject'],
                'message' => $data['message'] ?? $defaultContent['message'],
                'rank_contents' => $rankContents,
                'status' => 'draft',
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);
            $campaign->save();

            if ($isUpdating) {
                $campaign->recipients()->delete();
                $campaign->update([
                    'queued_at' => null,
                    'started_at' => null,
                    'finished_at' => null,
                ]);
            }

            if (($data['dispatch_now'] ?? true) && $campaign->is_active) {
                $this->dispatch($campaign);
            }

            return $campaign->refresh();
        });
    }

    public function create(array $data): EmailCampaign
    {
        return $this->save($data);
    }

    public function dispatch(EmailCampaign $campaign): EmailCampaign
    {
        $campaign->update([
            'status' => 'queued',
            'queued_at' => now(),
            'finished_at' => null,
        ]);

        DispatchEmailCampaignJob::dispatch($campaign->id)->onQueue('emails');

        return $campaign->refresh();
    }

    public function retry(EmailCampaign $campaign): EmailCampaign
    {
        $campaign->recipients()
            ->whereIn('status', ['failed', 'pending'])
            ->orderBy('id')
            ->chunkById(500, function ($recipients) {
                foreach ($recipients as $recipient) {
                    $recipient->update([
                        'status' => 'queued',
                        'queued_at' => now(),
                        'failed_at' => null,
                        'last_error' => null,
                    ]);

                    SendCampaignEmailJob::dispatch($recipient->id)->onQueue('emails');
                }
            });

        $campaign->update([
            'status' => 'queued',
            'queued_at' => now(),
            'finished_at' => null,
        ]);

        return $campaign->refresh();
    }

    public function markFinishedIfComplete(int $campaignId): void
    {
        $remaining = EmailCampaignRecipient::query()
            ->where('campaign_id', $campaignId)
            ->whereIn('status', ['pending', 'queued', 'sending'])
            ->exists();

        if (! $remaining) {
            $hasFailed = EmailCampaignRecipient::query()
                ->where('campaign_id', $campaignId)
                ->where('status', 'failed')
                ->exists();

            EmailCampaign::query()
                ->where('id', $campaignId)
                ->update([
                    'status' => $hasFailed ? 'partial_failed' : 'sent',
                    'finished_at' => now(),
                ]);
        }
    }
}
