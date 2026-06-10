<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailCampaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'target_rank',
        'frequency',
        'send_time',
        'channel',
        'subject',
        'message',
        'rank_contents',
        'status',
        'is_active',
        'queued_at',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'rank_contents' => 'array',
        'queued_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function recipients()
    {
        return $this->hasMany(EmailCampaignRecipient::class, 'campaign_id');
    }

    public function contentForRank(?string $rank): array
    {
        foreach ($this->rank_contents ?? [] as $content) {
            if (($content['rank'] ?? null) === $rank) {
                return [
                    'subject' => $content['subject'],
                    'message' => $content['message'],
                ];
            }
        }

        return [
            'subject' => $this->subject,
            'message' => $this->message,
        ];
    }
}
