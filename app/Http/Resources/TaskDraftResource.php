<?php

namespace App\Http\Resources;

use App\Models\AuditLog;
use App\Models\TaskDraft;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin TaskDraft
 */
class TaskDraftResource extends JsonResource
{
    /**
     * @param  Collection<int, AuditLog>|null  $auditLogs
     */
    public function __construct(
        $resource,
        private readonly ?Collection $auditLogs = null,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'draft' => [
                'type' => $this->type,
                'title' => $this->title,
                'summary' => $this->summary,
                'priority' => $this->priority,
                'suggested_project' => $this->suggested_project,
                'suggested_team' => $this->suggested_team,
                'confidence' => $this->confidence,
                'missing_information' => $this->missing_information ?? [],
                'suggested_next_action' => $this->suggested_next_action,
            ],
            'incoming_email' => $this->whenLoaded('incomingEmail', fn () => [
                'id' => $this->incomingEmail->id,
                'external_message_id' => $this->incomingEmail->external_message_id,
                'from' => $this->incomingEmail->from_email,
                'subject' => $this->incomingEmail->subject,
                'body' => $this->incomingEmail->body,
                'status' => $this->incomingEmail->status->value,
                'created_at' => $this->incomingEmail->created_at?->toIso8601String(),
            ]),
            'ai_evaluation' => $this->when(
                $this->relationLoaded('incomingEmail') && $this->incomingEmail?->relationLoaded('aiEvaluations'),
                function () {
                    $evaluation = $this->incomingEmail->aiEvaluations->sortByDesc('id')->first();

                    if ($evaluation === null) {
                        return null;
                    }

                    return [
                        'id' => $evaluation->id,
                        'provider' => $evaluation->provider,
                        'status' => $evaluation->status->value,
                        'confidence' => $evaluation->confidence,
                        'parsed_output' => $evaluation->parsed_output,
                        'raw_response' => $evaluation->raw_response,
                        'error_message' => $evaluation->error_message,
                        'created_at' => $evaluation->created_at?->toIso8601String(),
                    ];
                },
            ),
            'approval_decisions' => $this->whenLoaded('approvalDecisions', fn () => $this->approvalDecisions->map(fn ($decision) => [
                'id' => $decision->id,
                'action' => $decision->action->value,
                'operator_note' => $decision->operator_note,
                'overridden_fields' => $decision->overridden_fields,
                'created_at' => $decision->created_at?->toIso8601String(),
            ])),
            'audit_logs' => $this->auditLogs?->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'entity_type' => $log->entity_type,
                'entity_id' => $log->entity_id,
                'action' => $log->action,
                'metadata' => $log->metadata,
                'created_at' => $log->created_at?->toIso8601String(),
            ]),
        ];
    }
}
