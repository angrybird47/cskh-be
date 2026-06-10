<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerTimeline extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'user_id',
        'event_at',
        'type',
        'action',
        'details',
        'metadata',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'user_id' => 'integer',
        'event_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
