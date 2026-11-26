<?php

namespace Tests\Feature\Api\V1;

use App\Models\AiAnalysis;
use App\Models\GrainAssessment;
use App\Models\MillingRecord;
use App\Models\ProductionRecord;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class MillingDomainApiV1Test extends TestCase
{
    use RefreshDatabase;

    public function test_all_domain_v1_endpoints_require_a_jwt(): void
    {
        $this->getJson('/api/v1/grain-assessments')->assertUnauthorized();
        $this->getJson('/api/v1/ai-analyses')->assertUnauthorized();
        $this->getJson('/api/v1/milling-records')->assertUnauthorized();
        $this->getJson('/api/v1/milling-records/low-recovery')->assertUnauthorized();
        $this->getJson('/api/v1/production-records')->assertUnauthorized();
        $this->getJson('/api/v1/reports')->assertUnauthorized();
        $this->getJson('/api/v1/reports/dashboard')->assertUnauthorized();
    }

    public function test_grain_assessments_full_v1_lifecycle_filters_sorting_includes_and_least_privilege(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_manager' => false]);
        $otherOperator = User::factory()->create(['role' => 'operator', 'is_manager' => false]);
        $manager = User::factory()->create(['role' => 'mill_manager', 'is_manager' => true]);

        $operatorToken = $this->tokenFor($operator);
        $otherToken = $this->tokenFor($otherOperator);
        $managerToken = $this->tokenFor($manager);

        // Operator creates assessment for self -> 201
        $created = $this->withToken($operatorToken)->postJson('/api/v1/grain-assessments', [
            'data' => [
                'type' => 'grain-assessment',
                'attributes' => [
                    'riceVariety' => 'NSIC Rc222',
                    'sampleWeightKg' => 12.5,
                    'harvestDate' => '2026-10-15',
                    'originLocation' => 'Nueva Ecija',
                    'wholeGrainPercentage' => 84.5,
                    'moistureContentPercentage' => 13.2,
                    'qualityGrade' => 'Grade A',
                    'status' => 'Approved',
                ],
                'relationships' => ['user' => ['data' => ['id' => $operator->id]]],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.type', 'grain-assessment')
            ->assertJsonPath('data.attributes.riceVariety', 'NSIC Rc222')
            ->assertJsonPath('data.attributes.wholeGrainPercentage', '84.50')
            ->assertJsonPath('data.relationships.author.data.id', $operator->id);

        $assessmentId = $created->json('data.id');

        // Least privilege: operator cannot create for another user -> 422
        $this->withToken($operatorToken)->postJson('/api/v1/grain-assessments', [
            'data' => [
                'attributes' => ['riceVariety' => 'Dinorado', 'sampleWeightKg' => 5.0],
                'relationships' => ['user' => ['data' => ['id' => $otherOperator->id]]],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('data.relationships.user.data.id');

        // Manager CAN create for another user -> 201
        $this->withToken($managerToken)->postJson('/api/v1/grain-assessments', [
            'data' => [
                'attributes' => [
                    'riceVariety' => 'NSIC Rc160',
                    'sampleWeightKg' => 20.0,
                    'qualityGrade' => 'Grade B',
                    'status' => 'Pending',
                ],
                'relationships' => ['user' => ['data' => ['id' => $otherOperator->id]]],
            ],
        ])->assertCreated()->assertJsonPath('data.relationships.author.data.id', $otherOperator->id);

        // List: filters, sorting, optional includes, and conditional omission of detail metrics
        $list = $this->withToken($operatorToken)
            ->getJson('/api/v1/grain-assessments?riceVariety=*NSIC*&status=Approved,Pending&sort=-sampleWeightKg&include=author')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.attributes.riceVariety', 'NSIC Rc160')
            ->assertJsonPath('data.1.attributes.riceVariety', 'NSIC Rc222')
            ->assertJsonMissingPath('data.1.attributes.wholeGrainPercentage')
            ->assertJsonMissingPath('data.1.attributes.moistureContentPercentage')
            ->assertJsonPath('data.1.includes.author.attributes.name', $operator->name);

        // Invalid include -> 422
        $this->withToken($operatorToken)
            ->getJson('/api/v1/grain-assessments?include=invalidRelation')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('include');

        // Detail endpoint shows physical quality metrics
        $this->withToken($operatorToken)
            ->getJson('/api/v1/grain-assessments/'.$assessmentId.'?include=author')
            ->assertOk()
            ->assertJsonPath('data.attributes.wholeGrainPercentage', '84.50')
            ->assertJsonPath('data.includes.author.id', $operator->id);

        // Other operator cannot PATCH someone else's assessment -> 403
        $this->withToken($otherToken)
            ->patchJson('/api/v1/grain-assessments/'.$assessmentId, [
                'data' => ['attributes' => ['status' => 'Rejected']],
            ])->assertForbidden();

        // Owner can PATCH own assessment but cannot change author -> 422
        $this->withToken($operatorToken)
            ->patchJson('/api/v1/grain-assessments/'.$assessmentId, [
                'data' => ['relationships' => ['user' => ['data' => ['id' => $otherOperator->id]]]],
            ])->assertUnprocessable()->assertJsonValidationErrors('data.relationships.user.data.id');

        $this->withToken($operatorToken)
            ->patchJson('/api/v1/grain-assessments/'.$assessmentId, [
                'data' => ['attributes' => ['originLocation' => 'Isabela']],
            ])->assertOk()->assertJsonPath('data.attributes.originLocation', 'Isabela');

        // Operator cannot PUT (replace) -> 403; manager CAN PUT -> 200
        $replacePayload = [
            'data' => [
                'attributes' => [
                    'riceVariety' => 'Jasmine',
                    'sampleWeightKg' => 15.0,
                    'harvestDate' => '2026-10-20',
                    'originLocation' => 'Tarlac',
                    'imagePath' => null,
                    'wholeGrainPercentage' => 88.0,
                    'brokenGrainPercentage' => 5.0,
                    'chalkyGrainPercentage' => 3.0,
                    'discoloredGrainPercentage' => 1.0,
                    'moistureContentPercentage' => 13.5,
                    'impurityPercentage' => 0.5,
                    'defectiveGrainPercentage' => 2.5,
                    'qualityGrade' => 'Grade A',
                    'status' => 'Approved',
                ],
                'relationships' => ['user' => ['data' => ['id' => $operator->id]]],
            ],
        ];
        $this->withToken($operatorToken)->putJson('/api/v1/grain-assessments/'.$assessmentId, $replacePayload)->assertForbidden();
        $this->withToken($managerToken)->putJson('/api/v1/grain-assessments/'.$assessmentId, $replacePayload)
            ->assertOk()
            ->assertJsonPath('data.attributes.riceVariety', 'Jasmine');

        // Owner deletes -> 200; second delete -> 404
        $this->withToken($operatorToken)->deleteJson('/api/v1/grain-assessments/'.$assessmentId)
            ->assertOk()
            ->assertJsonPath('message', 'Grain assessment successfully deleted');
        $this->withToken($operatorToken)->deleteJson('/api/v1/grain-assessments/'.$assessmentId)->assertNotFound();
    }

    public function test_ai_analyses_v1_crud_auto_sync_and_ownership_rules(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $otherOperator = User::factory()->create(['role' => 'operator']);
        $manager = User::factory()->create(['role' => 'mill_manager', 'is_manager' => true]);

        $assessment = GrainAssessment::factory()->for($operator)->create(['status' => 'Pending', 'quality_grade' => null]);
        $otherAssessment = GrainAssessment::factory()->for($otherOperator)->create(['status' => 'Pending']);

        // Operator cannot attach AI analysis to another user's assessment -> 422
        $this->withToken($this->tokenFor($operator))->postJson('/api/v1/ai-analyses', [
            'data' => [
                'attributes' => [
                    'aiQualityGrade' => 'Grade A',
                    'confidenceScore' => 95.5,
                ],
                'relationships' => ['grainAssessment' => ['data' => ['id' => $otherAssessment->id]]],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('data.relationships.grainAssessment.data.id');

        // Operator creates AI analysis for own assessment -> 201 and auto-syncs assessment
        $created = $this->withToken($this->tokenFor($operator))->postJson('/api/v1/ai-analyses', [
            'data' => [
                'attributes' => [
                    'aiQualityGrade' => 'Grade A',
                    'confidenceScore' => 94.25,
                    'detectedDefects' => ['chalky'],
                    'gradeDistribution' => ['Grade A' => 85, 'Grade B' => 15],
                    'millingRecommendation' => 'Full Milling',
                    'expectedMillingRecoveryPercentage' => 67.5,
                    'aiNotes' => 'Clean sample',
                ],
                'relationships' => ['grainAssessment' => ['data' => ['id' => $assessment->id]]],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.type', 'ai-analysis')
            ->assertJsonPath('data.attributes.aiQualityGrade', 'Grade A');

        $analysisId = $created->json('data.id');
        $this->assertSame('Grade A', $assessment->fresh()->quality_grade);
        $this->assertSame('Assessed', $assessment->fresh()->status);

        // Duplicate AI analysis for same grain assessment -> 422
        $this->withToken($this->tokenFor($manager))->postJson('/api/v1/ai-analyses', [
            'data' => [
                'attributes' => ['aiQualityGrade' => 'Grade B', 'confidenceScore' => 80],
                'relationships' => ['grainAssessment' => ['data' => ['id' => $assessment->id]]],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('data.relationships.grainAssessment.data.id');

        // List hides verbose fields; show displays them; include=grainAssessment works
        $this->withToken($this->tokenFor($operator))
            ->getJson('/api/v1/ai-analyses?aiQualityGrade=Grade A&minConfidence=90&include=grainAssessment')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonMissingPath('data.0.attributes.detectedDefects')
            ->assertJsonPath('data.0.includes.id', $assessment->id);

        $this->withToken($this->tokenFor($operator))
            ->getJson('/api/v1/ai-analyses/'.$analysisId)
            ->assertOk()
            ->assertJsonPath('data.attributes.aiNotes', 'Clean sample');

        // Other operator cannot PATCH or DELETE -> 403
        $this->withToken($this->tokenFor($otherOperator))
            ->patchJson('/api/v1/ai-analyses/'.$analysisId, ['data' => ['attributes' => ['aiNotes' => 'Tampered']]])
            ->assertForbidden();

        // Owner can PATCH and syncs quality grade
        $this->withToken($this->tokenFor($operator))
            ->patchJson('/api/v1/ai-analyses/'.$analysisId, [
                'data' => ['attributes' => ['aiQualityGrade' => 'Grade B']],
            ])->assertOk()->assertJsonPath('data.attributes.aiQualityGrade', 'Grade B');
        $this->assertSame('Grade B', $assessment->fresh()->quality_grade);

        // Delete -> 200
        $this->withToken($this->tokenFor($operator))->deleteJson('/api/v1/ai-analyses/'.$analysisId)->assertOk();
    }

    public function test_milling_records_and_low_recovery_and_nested_user_routes(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $otherOperator = User::factory()->create(['role' => 'operator']);
        $manager = User::factory()->create(['role' => 'mill_manager', 'is_manager' => true]);

        $operatorToken = $this->tokenFor($operator);
        $managerToken = $this->tokenFor($manager);

        // Nested create under /users/{user}/milling-records
        $created = $this->withToken($operatorToken)->postJson('/api/v1/users/'.$operator->id.'/milling-records', [
            'data' => [
                'attributes' => [
                    'batchNumber' => 'BATCH-2026-001',
                    'millingDate' => '2026-11-20',
                    'riceInputKg' => 1000,
                    'milledOutputKg' => 550,
                    'riceVariety' => 'Dinorado',
                    'notes' => 'Moisture was slightly high',
                    'status' => 'Completed',
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.type', 'milling-record')
            ->assertJsonPath('data.attributes.millingRecoveryRate', '55.00');

        $recordId = $created->json('data.id');

        // Updating with the SAME batchNumber must succeed (regression check for unique ignore fix)
        $this->withToken($operatorToken)->patchJson('/api/v1/users/'.$operator->id.'/milling-records/'.$recordId, [
            'data' => [
                'attributes' => [
                    'batchNumber' => 'BATCH-2026-001',
                    'notes' => 'Updated batch note',
                ],
            ],
        ])->assertOk()->assertJsonPath('data.attributes.notes', 'Updated batch note');

        // Scoped bindings prevent accessing another user's nested record -> 404
        $this->withToken($this->tokenFor($otherOperator))
            ->patchJson('/api/v1/users/'.$otherOperator->id.'/milling-records/'.$recordId, [
                'data' => ['attributes' => ['notes' => 'Hacked']],
            ])->assertNotFound();

        // High recovery batch for comparison
        MillingRecord::factory()->for($operator)->create([
            'batch_number' => 'BATCH-2026-002',
            'rice_input_kg' => 1000,
            'milled_output_kg' => 680,
            'status' => 'Completed',
        ]);

        // Low recovery V1 endpoint returns only batches below threshold
        $this->withToken($operatorToken)
            ->getJson('/api/v1/milling-records/low-recovery?threshold=60')
            ->assertOk()
            ->assertJsonPath('data.threshold', 60)
            ->assertJsonPath('data.alertCount', 1)
            ->assertJsonPath('data.records.data.0.attributes.batchNumber', 'BATCH-2026-001');

        // List omits notes and supports filtering & sorting
        $this->withToken($operatorToken)
            ->getJson('/api/v1/milling-records?status=Completed&sort=-millingRecoveryRate')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.attributes.batchNumber', 'BATCH-2026-002')
            ->assertJsonMissingPath('data.0.attributes.notes');

        // Manager can PUT replace; operator cannot
        $replaceBody = [
            'data' => [
                'attributes' => [
                    'batchNumber' => 'BATCH-2026-001',
                    'millingDate' => '2026-11-21',
                    'riceInputKg' => 1000,
                    'milledOutputKg' => 620,
                    'riceVariety' => 'Dinorado',
                    'notes' => 'Re-milled',
                    'status' => 'Completed',
                ],
                'relationships' => ['user' => ['data' => ['id' => $operator->id]]],
            ],
        ];
        $this->withToken($operatorToken)->putJson('/api/v1/milling-records/'.$recordId, $replaceBody)->assertForbidden();
        $this->withToken($managerToken)->putJson('/api/v1/milling-records/'.$recordId, $replaceBody)
            ->assertOk()
            ->assertJsonPath('data.attributes.millingRecoveryRate', '62.00');
    }

    public function test_production_records_v1_crud_filtering_and_nested_routes(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $milling = MillingRecord::factory()->for($operator)->create(['status' => 'Completed']);
        $token = $this->tokenFor($operator);

        $created = $this->withToken($token)->postJson('/api/v1/users/'.$operator->id.'/production-records', [
            'data' => [
                'attributes' => [
                    'productionDate' => '2026-11-22',
                    'totalOutputKg' => 650.5,
                    'riceVariety' => 'Sinandomeng',
                    'notes' => 'Morning shift',
                ],
                'relationships' => [
                    'millingRecord' => ['data' => ['id' => $milling->id]],
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.type', 'production-record')
            ->assertJsonPath('data.relationships.millingRecord.data.id', $milling->id);

        $id = $created->json('data.id');

        $this->withToken($token)
            ->getJson('/api/v1/production-records?riceVariety=*Sina*&include=author,millingRecord')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonMissingPath('data.0.attributes.notes')
            ->assertJsonPath('data.0.includes.millingRecord.id', $milling->id);

        $this->withToken($token)
            ->getJson('/api/v1/production-records/'.$id)
            ->assertOk()
            ->assertJsonPath('data.attributes.notes', 'Morning shift');

        $this->withToken($token)
            ->deleteJson('/api/v1/users/'.$operator->id.'/production-records/'.$id)
            ->assertOk();
        $this->assertSoftDeleted('production_records', ['id' => $id]);
    }

    public function test_reports_v1_enforce_least_privilege_for_operators_and_work_for_managers(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_manager' => false]);
        $manager = User::factory()->create(['role' => 'mill_manager', 'is_manager' => true]);

        $operatorToken = $this->tokenFor($operator);
        $managerToken = $this->tokenFor($manager);

        $assessment = GrainAssessment::factory()->for($operator)->create(['quality_grade' => 'Grade A', 'status' => 'Approved']);
        $milling = MillingRecord::factory()->for($operator)->for($assessment)->create([
            'milling_date' => '2026-11-20',
            'rice_input_kg' => 1000,
            'milled_output_kg' => 650,
            'status' => 'Completed',
        ]);
        ProductionRecord::factory()->for($operator)->create([
            'milling_record_id' => $milling->id,
            'production_date' => '2026-11-21',
            'total_output_kg' => 650,
        ]);

        // Least privilege: operator gets 403 on every reports endpoint
        $this->withToken($operatorToken)->getJson('/api/v1/reports')->assertForbidden();
        $this->withToken($operatorToken)->getJson('/api/v1/reports/dashboard')->assertForbidden();
        $this->withToken($operatorToken)->getJson('/api/v1/reports/production?group_by=monthly')->assertForbidden();
        $this->withToken($operatorToken)->postJson('/api/v1/reports', [
            'data' => [
                'attributes' => [
                    'reportType' => 'full_summary',
                    'startDate' => '2026-11-01',
                    'endDate' => '2026-11-30',
                ],
            ],
        ])->assertForbidden();

        // Manager accesses analytics endpoints (including monthly grouping on SQLite)
        $this->withToken($managerToken)->getJson('/api/v1/reports/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_assessments', 1);

        $this->withToken($managerToken)->getJson('/api/v1/reports/production?group_by=monthly')
            ->assertOk()
            ->assertJsonPath('data.group_by', 'monthly');

        // Manager saves a report snapshot -> 201
        $saved = $this->withToken($managerToken)->postJson('/api/v1/reports', [
            'data' => [
                'attributes' => [
                    'reportType' => 'full_summary',
                    'startDate' => '2026-11-01',
                    'endDate' => '2026-11-30',
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.type', 'report')
            ->assertJsonPath('data.attributes.reportType', 'full_summary');

        $reportId = $saved->json('data.id');

        // List omits heavy reportData; show includes it
        $this->withToken($managerToken)->getJson('/api/v1/reports?reportType=full_summary&include=author')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonMissingPath('data.0.attributes.reportData')
            ->assertJsonPath('data.0.includes.id', $manager->id);

        $this->withToken($managerToken)->getJson('/api/v1/reports/'.$reportId)
            ->assertOk()
            ->assertJsonPath('data.attributes.reportData.dashboard.total_assessments', 1);

        // Export formats
        $this->withToken($managerToken)->getJson('/api/v1/reports/'.$reportId.'/export/pdf')
            ->assertOk()
            ->assertJsonPath('data.format', 'pdf');

        $this->withToken($managerToken)->getJson('/api/v1/reports/'.$reportId.'/export/csv')
            ->assertUnprocessable();

        // Authors endpoint includes domain record authors and supports domain includes
        $this->withToken($managerToken)->getJson('/api/v1/authors/'.$operator->id.'?include=grainAssessments,millingRecords')
            ->assertOk()
            ->assertJsonCount(1, 'data.includes.grainAssessments')
            ->assertJsonCount(1, 'data.includes.millingRecords');

        // Delete report -> 200; second delete -> 404
        $this->withToken($managerToken)->deleteJson('/api/v1/reports/'.$reportId)->assertOk();
        $this->withToken($managerToken)->deleteJson('/api/v1/reports/'.$reportId)->assertNotFound();
    }

    private function tokenFor(User $user): string
    {
        return JWTAuth::fromUser($user);
    }
}
