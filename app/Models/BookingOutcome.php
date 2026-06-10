<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingOutcome extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'positive_feedback',
        'recognized_as_assistant',
        'customer_initiated_contact',
        'repeat_booking',
        'referred_others',
        'became_advocate',
    ];

    protected $casts = [
        'booking_id' => 'integer',
        'positive_feedback' => 'boolean',
        'recognized_as_assistant' => 'boolean',
        'customer_initiated_contact' => 'boolean',
        'repeat_booking' => 'boolean',
        'referred_others' => 'boolean',
        'became_advocate' => 'boolean',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
