<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TierConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'average_bill_weight',
        'order_count_weight',
        'lifetime_weight',
        'recency_weight',
        'silver_threshold',
        'gold_threshold',
        'platinum_threshold',
        'diamond_threshold',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'average_bill_weight' => 'decimal:6',
        'order_count_weight' => 'integer',
        'lifetime_weight' => 'integer',
        'recency_weight' => 'integer',
        'silver_threshold' => 'integer',
        'gold_threshold' => 'integer',
        'platinum_threshold' => 'integer',
        'diamond_threshold' => 'integer',
        'is_active' => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
