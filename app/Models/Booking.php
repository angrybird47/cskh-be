<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'venue_id',
        'booking_date',
        'booking_time',
        'guests',
        'amount',
        'notes',
        'customer_request',
        'consultant_advice',
        'working_note',
        'status',
        'menu_items',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'venue_id' => 'integer',
        'booking_date' => 'date',
        'guests' => 'integer',
        'amount' => 'decimal:2',
        'menu_items' => 'array',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    public function cskhActions()
    {
        return $this->hasOne(BookingCskhAction::class);
    }

    public function outcome()
    {
        return $this->hasOne(BookingOutcome::class);
    }
}
