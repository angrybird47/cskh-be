<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'order_count',
        'credit',
        'average_bill',
        'frequency',
        'frequency_at',
        'first_order_at',
        'last_order_at',
        'tier',
        'relationship_stage',
        'interaction_count',
        'cancel_rate',
        'return_rate',
        'referral_count',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'order_count' => 'integer',
        'credit' => 'decimal:2',
        'average_bill' => 'decimal:2',
        'frequency' => 'integer',
        'frequency_at' => 'datetime',
        'first_order_at' => 'date',
        'last_order_at' => 'datetime',
        'relationship_stage' => 'integer',
        'interaction_count' => 'integer',
        'cancel_rate' => 'decimal:2',
        'return_rate' => 'decimal:2',
        'referral_count' => 'integer',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
