<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionRecord extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'milling_record_id',
        'production_date',
        'total_output_kg',
        'rice_variety',
        'notes',
    ];

    protected $casts = [
        'production_date'  => 'date',
        'total_output_kg'  => 'decimal:3',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function millingRecord(): BelongsTo
    {
        return $this->belongsTo(MillingRecord::class);
    }
}
