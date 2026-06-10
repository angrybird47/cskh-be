<?php

namespace App\Jobs;

use App\Models\EmailCampaignRecipient;
use App\Services\EmailCampaignService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendCampaignEmailJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    public int $timeout = 120;

    public function __construct(private readonly int $recipientId)
    {
    }

    public function backoff(): array
    {
        return [60, 300, 900, 1800, 3600];
    }

    public function handle(EmailCampaignService $service): void
    {
        $recipient = EmailCampaignRecipient::query()
            ->with('campaign')
            ->find($this->recipientId);

        if (! $recipient || ! $recipient->campaign || $recipient->status === 'sent') {
            return;
        }

        $recipient->update([
            'status' => 'sending',
            'attempts' => $recipient->attempts + 1,
            'last_error' => null,
        ]);

        try {
            Mail::html($this->renderMessage($recipient), function ($message) use ($recipient) {
                $message
                    ->to($recipient->email, $recipient->customer_name)
                    ->subject($this->renderSubject($recipient));
            });

            $recipient->update([
                'status' => 'sent',
                'sent_at' => now(),
                'failed_at' => null,
                'last_error' => null,
            ]);
        } catch (\Throwable $exception) {
            $recipient->update([
                'status' => $this->attempts() >= $this->tries ? 'failed' : 'queued',
                'failed_at' => $this->attempts() >= $this->tries ? now() : null,
                'last_error' => mb_substr($exception->getMessage(), 0, 2000),
            ]);

            throw $exception;
        } finally {
            $service->markFinishedIfComplete($recipient->campaign_id);
        }
    }

    public function failed(\Throwable $exception): void
    {
        $recipient = EmailCampaignRecipient::query()->find($this->recipientId);

        if (! $recipient) {
            return;
        }

        $recipient->update([
            'status' => 'failed',
            'failed_at' => now(),
            'last_error' => mb_substr($exception->getMessage(), 0, 2000),
        ]);

        app(EmailCampaignService::class)->markFinishedIfComplete($recipient->campaign_id);
    }

    private function renderSubject(EmailCampaignRecipient $recipient): string
    {
        $content = $recipient->campaign->contentForRank($recipient->rank);

        return $this->replaceVariables($content['subject'], $recipient);
    }

    private function renderMessage(EmailCampaignRecipient $recipient): string
    {
        $content = $recipient->campaign->contentForRank($recipient->rank);
        $message = e($this->replaceVariables($content['message'], $recipient));

        return nl2br($message);
    }

    private function replaceVariables(string $content, EmailCampaignRecipient $recipient): string
    {
        return strtr($content, [
            '{name}' => $recipient->customer_name ?? '',
            '{rank}' => $recipient->rank ?? '',
            '{email}' => $recipient->email,
        ]);
    }
}
