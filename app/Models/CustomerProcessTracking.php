<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerProcessTracking extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'confirmation_count',
        'last_confirmation_at',
        'personalization_count',
        'last_personalization_at',
        'experience_check_count',
        'last_experience_check_at',
        'nurturing_count',
        'last_nurturing_at',
        'insight_update_count',
        'last_insight_update_at',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'confirmation_count' => 'integer',
        'last_confirmation_at' => 'datetime',
        'personalization_count' => 'integer',
        'last_personalization_at' => 'datetime',
        'experience_check_count' => 'integer',
        'last_experience_check_at' => 'datetime',
        'nurturing_count' => 'integer',
        'last_nurturing_at' => 'datetime',
        'insight_update_count' => 'integer',
        'last_insight_update_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
