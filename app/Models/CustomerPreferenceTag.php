<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerPreferenceTag extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'tag_type',
        'tag_value',
    ];

    protected $casts = [
        'customer_id' => 'integer',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
