<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function profile()
    {
        return $this->hasOne(CustomerProfile::class);
    }

    public function metric()
    {
        return $this->hasOne(CustomerMetric::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function processTracking()
    {
        return $this->hasOne(CustomerProcessTracking::class);
    }

    public function outcome()
    {
        return $this->hasOne(CustomerOutcome::class);
    }

    public function timelines()
    {
        return $this->hasMany(CustomerTimeline::class);
    }

    public function insights()
    {
        return $this->hasMany(CustomerInsight::class);
    }

    public function preferenceTags()
    {
        return $this->hasMany(CustomerPreferenceTag::class)->orderBy('id');
    }

}
