<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerInsightTag extends Model
{
    use HasFactory;

    protected $fillable = [
        'insight_id',
        'tag_type',
        'tag_value',
    ];

    protected $casts = [
        'insight_id' => 'integer',
    ];

    public function insight()
    {
        return $this->belongsTo(CustomerInsight::class, 'insight_id');
    }
}
