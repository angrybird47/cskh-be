<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'birthday',
        'gender',
        'occupation',
        'company',
        'area',
        'behavior_group',
        'device',
        'time_preference',
        'venue_types',
        'group_size',
        'advance_booking',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'birthday' => 'date',
        'venue_types' => 'array',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
