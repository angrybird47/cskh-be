<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerOutcome extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'chat_response_count',
        'last_chat_response_at',
        'rebooking_count',
        'last_rebooking_at',
        'positive_feedback_count',
        'last_positive_feedback_at',
        'proactive_contact_count',
        'last_proactive_contact_at',
        'return_usage_count',
        'last_return_usage_at',
        'referral_count',
        'last_referral_at',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'chat_response_count' => 'integer',
        'last_chat_response_at' => 'datetime',
        'rebooking_count' => 'integer',
        'last_rebooking_at' => 'datetime',
        'positive_feedback_count' => 'integer',
        'last_positive_feedback_at' => 'datetime',
        'proactive_contact_count' => 'integer',
        'last_proactive_contact_at' => 'datetime',
        'return_usage_count' => 'integer',
        'last_return_usage_at' => 'datetime',
        'referral_count' => 'integer',
        'last_referral_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
