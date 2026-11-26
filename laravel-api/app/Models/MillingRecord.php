<?php

namespace App\Models;

use App\Http\Filters\V1\QueryFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MillingRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'grain_assessment_id',
        'batch_number',
        'milling_date',
        'rice_input_kg',
        'milled_output_kg',
        'milling_recovery_rate',
        'rice_variety',
        'notes',
        'status',
    ];

    protected $casts = [
        'milling_date'           => 'date',
        'rice_input_kg'          => 'decimal:3',
        'milled_output_kg'       => 'decimal:3',
        'milling_recovery_rate'  => 'decimal:2',
    ];

    /**
     * Auto-calculate milling recovery rate before saving.
     */
    protected static function booted(): void
    {
        static::saving(function (MillingRecord $record) {
            if ($record->rice_input_kg > 0) {
                $record->milling_recovery_rate = round(
                    ($record->milled_output_kg / $record->rice_input_kg) * 100,
                    2
                );
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function grainAssessment(): BelongsTo
    {
        return $this->belongsTo(GrainAssessment::class);
    }

    public function productionRecord(): HasOne
    {
        return $this->hasOne(ProductionRecord::class);
    }

    public function scopeFilter(Builder $builder, QueryFilter $filters): Builder
    {
        return $filters->apply($builder);
    }
}
