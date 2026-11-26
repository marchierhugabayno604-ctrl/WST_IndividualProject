<?php

namespace App\Permissions\V1;

use App\Models\User;

/** Shared JWT ability names and the role to ability mapping. */
final class Abilities
{
    public const CreateProduct = 'product:create';
    public const CreateOwnProduct = 'product:own:create';
    public const ReadProduct = 'product:read';
    public const UpdateProduct = 'product:update';
    public const UpdateOwnProduct = 'product:own:update';
    public const ReplaceProduct = 'product:replace';
    public const DeleteProduct = 'product:delete';
    public const DeleteOwnProduct = 'product:own:delete';

    public const CreateGrainAssessment = 'grain-assessment:create';
    public const CreateOwnGrainAssessment = 'grain-assessment:own:create';
    public const ReadGrainAssessment = 'grain-assessment:read';
    public const UpdateGrainAssessment = 'grain-assessment:update';
    public const UpdateOwnGrainAssessment = 'grain-assessment:own:update';
    public const ReplaceGrainAssessment = 'grain-assessment:replace';
    public const DeleteGrainAssessment = 'grain-assessment:delete';
    public const DeleteOwnGrainAssessment = 'grain-assessment:own:delete';

    public const CreateAiAnalysis = 'ai-analysis:create';
    public const CreateOwnAiAnalysis = 'ai-analysis:own:create';
    public const ReadAiAnalysis = 'ai-analysis:read';
    public const UpdateAiAnalysis = 'ai-analysis:update';
    public const UpdateOwnAiAnalysis = 'ai-analysis:own:update';
    public const ReplaceAiAnalysis = 'ai-analysis:replace';
    public const DeleteAiAnalysis = 'ai-analysis:delete';
    public const DeleteOwnAiAnalysis = 'ai-analysis:own:delete';

    public const CreateMillingRecord = 'milling-record:create';
    public const CreateOwnMillingRecord = 'milling-record:own:create';
    public const ReadMillingRecord = 'milling-record:read';
    public const UpdateMillingRecord = 'milling-record:update';
    public const UpdateOwnMillingRecord = 'milling-record:own:update';
    public const ReplaceMillingRecord = 'milling-record:replace';
    public const DeleteMillingRecord = 'milling-record:delete';
    public const DeleteOwnMillingRecord = 'milling-record:own:delete';

    public const CreateProductionRecord = 'production-record:create';
    public const CreateOwnProductionRecord = 'production-record:own:create';
    public const ReadProductionRecord = 'production-record:read';
    public const UpdateProductionRecord = 'production-record:update';
    public const UpdateOwnProductionRecord = 'production-record:own:update';
    public const ReplaceProductionRecord = 'production-record:replace';
    public const DeleteProductionRecord = 'production-record:delete';
    public const DeleteOwnProductionRecord = 'production-record:own:delete';

    public const ReadReport = 'report:read';
    public const CreateReport = 'report:create';
    public const DeleteReport = 'report:delete';

    public const CreateUser = 'user:create';
    public const UpdateUser = 'user:update';
    public const ReplaceUser = 'user:replace';
    public const DeleteUser = 'user:delete';
    public const ReadUser = 'user:read';
    public const ReadOwnUser = 'user:own:read';
    public const UpdateOwnUser = 'user:own:update';

    /** @return list<string> */
    public static function getAbilities(User $user): array
    {
        if ($user->is_manager || $user->isMillManager() || $user->isAdmin()) {
            return [
                self::CreateProduct, self::ReadProduct, self::UpdateProduct,
                self::ReplaceProduct, self::DeleteProduct,

                self::CreateGrainAssessment, self::ReadGrainAssessment, self::UpdateGrainAssessment,
                self::ReplaceGrainAssessment, self::DeleteGrainAssessment,

                self::CreateAiAnalysis, self::ReadAiAnalysis, self::UpdateAiAnalysis,
                self::ReplaceAiAnalysis, self::DeleteAiAnalysis,

                self::CreateMillingRecord, self::ReadMillingRecord, self::UpdateMillingRecord,
                self::ReplaceMillingRecord, self::DeleteMillingRecord,

                self::CreateProductionRecord, self::ReadProductionRecord, self::UpdateProductionRecord,
                self::ReplaceProductionRecord, self::DeleteProductionRecord,

                self::ReadReport, self::CreateReport, self::DeleteReport,

                self::CreateUser, self::ReadUser, self::UpdateUser, self::ReplaceUser, self::DeleteUser,
            ];
        }

        return [
            self::CreateOwnProduct, self::ReadProduct, self::UpdateOwnProduct, self::DeleteOwnProduct,
            self::CreateOwnGrainAssessment, self::ReadGrainAssessment, self::UpdateOwnGrainAssessment, self::DeleteOwnGrainAssessment,
            self::CreateOwnAiAnalysis, self::ReadAiAnalysis, self::UpdateOwnAiAnalysis, self::DeleteOwnAiAnalysis,
            self::CreateOwnMillingRecord, self::ReadMillingRecord, self::UpdateOwnMillingRecord, self::DeleteOwnMillingRecord,
            self::CreateOwnProductionRecord, self::ReadProductionRecord, self::UpdateOwnProductionRecord, self::DeleteOwnProductionRecord,
            self::ReadOwnUser, self::UpdateOwnUser,
        ];
    }
}
