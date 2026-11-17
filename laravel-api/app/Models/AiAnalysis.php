<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAnalysis extends Model
{
    protected $table = 'ai_analyses';

    protected $fillable = [
        'grain_assessment_id',
        'ai_quality_grade',
        'confidence_score',
        'detected_defects',
        'grade_distribution',
        'milling_recommendation',
        'expected_milling_recovery_percentage',
        'ai_notes',
    ];

    protected $casts = [
        'detected_defects'                      => 'array',
        'grade_distribution'                    => 'array',
        'confidence_score'                      => 'decimal:2',
        'expected_milling_recovery_percentage'  => 'decimal:2',
    ];

    public function grainAssessment(): BelongsTo
    {
        return $this->belongsTo(GrainAssessment::class);
    }
}
