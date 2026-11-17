<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GrainAssessment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'rice_variety',
        'sample_weight_kg',
        'harvest_date',
        'origin_location',
        'image_path',
        'whole_grain_percentage',
        'broken_grain_percentage',
        'chalky_grain_percentage',
        'discolored_grain_percentage',
        'moisture_content_percentage',
        'impurity_percentage',
        'defective_grain_percentage',
        'quality_grade',
        'status',
    ];

    protected $casts = [
        'harvest_date'                  => 'date',
        'sample_weight_kg'              => 'decimal:3',
        'whole_grain_percentage'        => 'decimal:2',
        'broken_grain_percentage'       => 'decimal:2',
        'chalky_grain_percentage'       => 'decimal:2',
        'discolored_grain_percentage'   => 'decimal:2',
        'moisture_content_percentage'   => 'decimal:2',
        'impurity_percentage'           => 'decimal:2',
        'defective_grain_percentage'    => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function aiAnalysis(): HasOne
    {
        return $this->hasOne(AiAnalysis::class);
    }

    public function millingRecord(): HasOne
    {
        return $this->hasOne(MillingRecord::class);
    }
}
