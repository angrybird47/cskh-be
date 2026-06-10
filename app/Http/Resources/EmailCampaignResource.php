<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class EmailCampaignResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $stats = $this->recipientStats();
        $rankContents = $this->rankContents();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'targetRank' => $this->target_rank,
            'frequency' => $this->frequency,
            'sendTime' => $this->formatTime($this->send_time),
            'channel' => $this->channel,
            'subject' => $this->subject,
            'message' => $this->message,
            'rankContents' => $rankContents,
            'status' => $this->status,
            'isActive' => (bool) $this->is_active,
            'queuedAt' => $this->queued_at?->toISOString(),
            'startedAt' => $this->started_at?->toISOString(),
            'finishedAt' => $this->finished_at?->toISOString(),
            'stats' => [
                'total' => (int) ($stats['total'] ?? 0),
                'pending' => (int) ($stats['pending'] ?? 0),
                'queued' => (int) ($stats['queued'] ?? 0),
                'sending' => (int) ($stats['sending'] ?? 0),
                'sent' => (int) ($stats['sent'] ?? 0),
                'failed' => (int) ($stats['failed'] ?? 0),
            ],
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }

    private function rankContents(): array
    {
        if ($this->rank_contents) {
            return collect($this->rank_contents)
                ->mapWithKeys(fn (array $content) => [
                    $content['rank'] => [
                        'subject' => $content['subject'],
                        'message' => $content['message'],
                    ],
                ])
                ->all();
        }

        $content = [
            'subject' => $this->subject,
            'message' => $this->message,
        ];

        return [
            'silver' => $content,
            'gold' => $content,
            'platinum' => $content,
            'diamond' => $content,
        ];
    }

    private function recipientStats(): array
    {
        if (! $this->exists) {
            return [];
        }

        $stats = $this->recipients()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $stats['total'] = array_sum($stats);

        return $stats;
    }

    private function formatTime(?string $value): ?string
    {
        return $value ? Carbon::parse($value)->format('H:i') : null;
    }
}
