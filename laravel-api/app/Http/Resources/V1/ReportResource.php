<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isList = $request->routeIs(['v1.reports.index', 'v1.users.reports.index']);

        $author = null;
        if ($this->relationLoaded('author')) {
            $author = new UserResource($this->author);
        } elseif ($this->relationLoaded('generatedBy')) {
            $author = new UserResource($this->generatedBy);
        }

        return [
            'type' => 'report',
            'id' => $this->id,
            'attributes' => [
                'reportType' => $this->report_type,
                'startDate' => $this->start_date?->toDateString(),
                'endDate' => $this->end_date?->toDateString(),
                'generatedAt' => $this->generated_at,
                'reportData' => $this->when(! $isList, $this->report_data),
                'createdAt' => $this->created_at,
                'updatedAt' => $this->updated_at,
            ],
            'relationships' => [
                'author' => [
                    'data' => [
                        'type' => 'user',
                        'id' => $this->generated_by,
                    ],
                    'links' => [
                        'self' => route('authors.show', ['author' => $this->generated_by]),
                    ],
                ],
            ],
            'includes' => $this->when($author !== null, $author),
            'links' => [
                'self' => route('v1.reports.show', ['report' => $this->id]),
            ],
        ];
    }
}
