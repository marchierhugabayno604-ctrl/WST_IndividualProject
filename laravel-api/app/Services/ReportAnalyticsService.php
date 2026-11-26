<?php

namespace App\Services;

use App\Models\GrainAssessment;
use App\Models\AiAnalysis;
use App\Models\MillingRecord;
use App\Models\ProductionRecord;
use Illuminate\Support\Facades\DB;

class ReportAnalyticsService
{
    // -------------------------------------------------------------------------
    // Shared date filter helper
    // -------------------------------------------------------------------------

    /**
     * Apply a date range filter on a query builder.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $column   The date column to filter on.
     * @param  string|null  $start  Y-m-d
     * @param  string|null  $end    Y-m-d
     */
    private function applyDateFilter($query, string $column, ?string $start, ?string $end)
    {
        if ($start) {
            $query->whereDate($column, '>=', $start);
        }
        if ($end) {
            $query->whereDate($column, '<=', $end);
        }
        return $query;
    }

    // -------------------------------------------------------------------------
    // Dashboard summary
    // -------------------------------------------------------------------------

    public function getDashboardSummary(?string $start, ?string $end): array
    {
        $assessmentQuery = $this->applyDateFilter(GrainAssessment::query(), 'created_at', $start, $end);
        $millingQuery    = $this->applyDateFilter(MillingRecord::query(), 'milling_date', $start, $end);

        $totalAssessments    = (clone $assessmentQuery)->count();
        $totalAiAssessments  = AiAnalysis::whereHas('grainAssessment', function ($q) use ($start, $end) {
            $this->applyDateFilter($q, 'created_at', $start, $end);
        })->count();

        $totalRiceMilled  = (clone $millingQuery)->where('status', 'Completed')->sum('rice_input_kg');
        $totalMilledOutput = (clone $millingQuery)->where('status', 'Completed')->sum('milled_output_kg');

        $avgQualityScore = (clone $assessmentQuery)
            ->whereNotNull('quality_grade')
            ->selectRaw("
                AVG(CASE quality_grade
                    WHEN 'Grade A'    THEN 4
                    WHEN 'Grade B'    THEN 3
                    WHEN 'Grade C'    THEN 2
                    WHEN 'Substandard' THEN 1
                    ELSE 0
                END) as avg_score
            ")
            ->value('avg_score');

        $gradeLabels = [4 => 'Grade A', 3 => 'Grade B', 2 => 'Grade C', 1 => 'Substandard', 0 => 'Rejected'];
        $avgGrade    = $avgQualityScore !== null
            ? ($gradeLabels[round($avgQualityScore)] ?? 'N/A')
            : 'N/A';

        $avgRecovery = (clone $millingQuery)
            ->where('status', 'Completed')
            ->whereNotNull('milling_recovery_rate')
            ->avg('milling_recovery_rate');

        return [
            'total_assessments'          => $totalAssessments,
            'total_ai_assessments'       => $totalAiAssessments,
            'total_rice_milled_kg'       => round((float) $totalRiceMilled, 3),
            'total_milling_output_kg'    => round((float) $totalMilledOutput, 3),
            'average_quality_grade'      => $avgGrade,
            'average_milling_recovery'   => $avgRecovery !== null ? round((float) $avgRecovery, 2) : null,
        ];
    }

    // -------------------------------------------------------------------------
    // Grain Quality Report
    // -------------------------------------------------------------------------

    public function getGrainQualityReport(?string $start, ?string $end): array
    {
        $query = $this->applyDateFilter(GrainAssessment::query(), 'created_at', $start, $end);

        $total = (clone $query)->count();

        $gradeDistribution = (clone $query)
            ->whereNotNull('quality_grade')
            ->select('quality_grade', DB::raw('COUNT(*) as count'))
            ->groupBy('quality_grade')
            ->pluck('count', 'quality_grade')
            ->toArray();

        $averages = (clone $query)->selectRaw('
            AVG(moisture_content_percentage)   as avg_moisture,
            AVG(impurity_percentage)           as avg_impurity,
            AVG(defective_grain_percentage)    as avg_defective,
            AVG(whole_grain_percentage)        as avg_whole,
            AVG(broken_grain_percentage)       as avg_broken,
            AVG(chalky_grain_percentage)       as avg_chalky,
            AVG(discolored_grain_percentage)   as avg_discolored
        ')->first();

        $history = (clone $query)
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->get([
                'id', 'user_id', 'rice_variety', 'sample_weight_kg',
                'quality_grade', 'moisture_content_percentage',
                'impurity_percentage', 'defective_grain_percentage', 'status', 'created_at',
            ]);

        return [
            'total_assessed'     => $total,
            'grade_distribution' => $gradeDistribution,
            'averages'           => [
                'moisture_content'  => $averages ? round((float) $averages->avg_moisture, 2)   : null,
                'impurity'          => $averages ? round((float) $averages->avg_impurity, 2)   : null,
                'defective_grain'   => $averages ? round((float) $averages->avg_defective, 2)  : null,
                'whole_grain'       => $averages ? round((float) $averages->avg_whole, 2)      : null,
                'broken_grain'      => $averages ? round((float) $averages->avg_broken, 2)     : null,
                'chalky_grain'      => $averages ? round((float) $averages->avg_chalky, 2)     : null,
                'discolored_grain'  => $averages ? round((float) $averages->avg_discolored, 2) : null,
            ],
            'history' => $history,
        ];
    }

    // -------------------------------------------------------------------------
    // AI Analysis Report
    // -------------------------------------------------------------------------

    public function getAiAnalysisReport(?string $start, ?string $end): array
    {
        $query = AiAnalysis::with('grainAssessment:id,rice_variety,created_at')
            ->whereHas('grainAssessment', function ($q) use ($start, $end) {
                $this->applyDateFilter($q, 'created_at', $start, $end);
            });

        $total = (clone $query)->count();

        $gradeDistribution = (clone $query)
            ->select('ai_quality_grade', DB::raw('COUNT(*) as count'))
            ->groupBy('ai_quality_grade')
            ->pluck('count', 'ai_quality_grade')
            ->toArray();

        $avgConfidence = (clone $query)->avg('confidence_score');

        // Flatten detected_defects JSON arrays and count occurrences
        $defectCounts = [];
        (clone $query)->pluck('detected_defects')->each(function ($defects) use (&$defectCounts) {
            if (is_array($defects)) {
                foreach ($defects as $defect) {
                    $defectCounts[$defect] = ($defectCounts[$defect] ?? 0) + 1;
                }
            }
        });
        arsort($defectCounts);

        $history = (clone $query)
            ->orderByDesc('created_at')
            ->get([
                'id', 'grain_assessment_id', 'ai_quality_grade',
                'confidence_score', 'detected_defects', 'milling_recommendation',
                'expected_milling_recovery_percentage', 'created_at',
            ]);

        return [
            'total_ai_assessments'  => $total,
            'grade_distribution'    => $gradeDistribution,
            'average_confidence'    => $avgConfidence !== null ? round((float) $avgConfidence, 2) : null,
            'defect_frequency'      => $defectCounts,
            'history'               => $history,
        ];
    }

    // -------------------------------------------------------------------------
    // Milling Performance Report
    // -------------------------------------------------------------------------

    public function getMillingPerformanceReport(?string $start, ?string $end): array
    {
        $query = $this->applyDateFilter(
            MillingRecord::query()->where('status', 'Completed'),
            'milling_date', $start, $end
        );

        $totals = (clone $query)->selectRaw('
            COUNT(*)                        as total_batches,
            SUM(rice_input_kg)              as total_input_kg,
            SUM(milled_output_kg)           as total_output_kg,
            AVG(milling_recovery_rate)      as avg_recovery_rate
        ')->first();

        $history = (clone $query)
            ->with('user:id,name', 'grainAssessment:id,rice_variety,quality_grade')
            ->orderByDesc('milling_date')
            ->get([
                'id', 'user_id', 'grain_assessment_id', 'batch_number',
                'milling_date', 'rice_input_kg', 'milled_output_kg',
                'milling_recovery_rate', 'rice_variety', 'notes',
            ]);

        // Input vs Output comparison grouped by date
        $comparison = (clone $query)
            ->select(
                DB::raw('DATE(milling_date) as date'),
                DB::raw('SUM(rice_input_kg) as total_input'),
                DB::raw('SUM(milled_output_kg) as total_output')
            )
            ->groupBy(DB::raw('DATE(milling_date)'))
            ->orderBy('date')
            ->get();

        return [
            'total_batches'         => $totals ? (int) $totals->total_batches  : 0,
            'total_input_kg'        => $totals ? round((float) $totals->total_input_kg,  3) : 0,
            'total_output_kg'       => $totals ? round((float) $totals->total_output_kg, 3) : 0,
            'avg_recovery_rate'     => $totals ? round((float) $totals->avg_recovery_rate, 2) : null,
            'input_output_comparison' => $comparison,
            'history'               => $history,
        ];
    }

    // -------------------------------------------------------------------------
    // Production Analytics
    // -------------------------------------------------------------------------

    public function getProductionAnalytics(?string $start, ?string $end, string $groupBy = 'daily'): array
    {
        $query = $this->applyDateFilter(ProductionRecord::query(), 'production_date', $start, $end);

        $totalOutput = (clone $query)->sum('total_output_kg');

        $driver = DB::connection()->getDriverName();

        $groupFormats = $driver === 'sqlite'
            ? [
                'daily'   => ['format' => "strftime('%Y-%m-%d', production_date)", 'label' => 'date'],
                'weekly'  => ['format' => "strftime('%Y-%W', production_date)",    'label' => 'week'],
                'monthly' => ['format' => "strftime('%Y-%m', production_date)",    'label' => 'month'],
                'yearly'  => ['format' => "strftime('%Y', production_date)",       'label' => 'year'],
            ]
            : [
                'daily'   => ['format' => 'DATE(production_date)',                 'label' => 'date'],
                'weekly'  => ['format' => 'YEARWEEK(production_date, 1)',          'label' => 'week'],
                'monthly' => ['format' => "DATE_FORMAT(production_date, '%Y-%m')", 'label' => 'month'],
                'yearly'  => ['format' => 'YEAR(production_date)',                 'label' => 'year'],
            ];

        $groupConfig = $groupFormats[$groupBy] ?? $groupFormats['daily'];

        $trends = (clone $query)
            ->select(
                DB::raw("{$groupConfig['format']} as period"),
                DB::raw('SUM(total_output_kg) as total_output'),
                DB::raw('COUNT(*) as record_count')
            )
            ->groupBy(DB::raw($groupConfig['format']))
            ->orderBy(DB::raw($groupConfig['format']))
            ->get();

        $history = (clone $query)
            ->with('user:id,name', 'millingRecord:id,batch_number,milling_recovery_rate')
            ->orderByDesc('production_date')
            ->get([
                'id', 'user_id', 'milling_record_id',
                'production_date', 'total_output_kg', 'rice_variety', 'notes',
            ]);

        return [
            'total_output_kg' => round((float) $totalOutput, 3),
            'group_by'        => $groupBy,
            'trends'          => $trends,
            'history'         => $history,
        ];
    }
}
