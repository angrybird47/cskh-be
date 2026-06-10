<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingCskhAction extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'sent_confirmation',
        'sent_menu_info',
        'provided_recommendation',
        'personalized_opening',
        'introduced_role',
        'asked_beyond_booking',
        'set_expectation',
    ];

    protected $casts = [
        'booking_id' => 'integer',
        'sent_confirmation' => 'boolean',
        'sent_menu_info' => 'boolean',
        'provided_recommendation' => 'boolean',
        'personalized_opening' => 'boolean',
        'introduced_role' => 'boolean',
        'asked_beyond_booking' => 'boolean',
        'set_expectation' => 'boolean',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
