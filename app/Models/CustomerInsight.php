<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerInsight extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'recorded_by',
        'recorded_at',
        'source',
        'relationship_stage',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'recorded_by' => 'integer',
        'recorded_at' => 'datetime',
        'relationship_stage' => 'integer',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function tags()
    {
        return $this->hasMany(CustomerInsightTag::class, 'insight_id');
    }
}
