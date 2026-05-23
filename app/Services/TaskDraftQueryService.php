<?php

namespace App\Services;

use App\Enums\AuditEntityType;
use App\Models\AuditLog;
use App\Models\TaskDraft;
use Illuminate\Support\Collection;

class TaskDraftQueryService
{
    public function findWithDetails(int $id): TaskDraft
    {
        return TaskDraft::query()
            ->with(['incomingEmail', 'incomingEmail.aiEvaluations', 'approvalDecisions'])
            ->findOrFail($id);
    }

    /**
     * @return Collection<int, AuditLog>
     */
    public function auditLogsFor(TaskDraft $taskDraft): Collection
    {
        $entityIds = [
            ['type' => AuditEntityType::TaskDraft->value, 'id' => $taskDraft->id],
            ['type' => AuditEntityType::IncomingEmail->value, 'id' => $taskDraft->incoming_email_id],
        ];

        if ($taskDraft->relationLoaded('incomingEmail') && $taskDraft->incomingEmail !== null) {
            foreach ($taskDraft->incomingEmail->aiEvaluations as $evaluation) {
                $entityIds[] = ['type' => AuditEntityType::AiEvaluation->value, 'id' => $evaluation->id];
            }
        }

        return AuditLog::query()
            ->where(function ($query) use ($entityIds): void {
                foreach ($entityIds as $entity) {
                    $query->orWhere(function ($inner) use ($entity): void {
                        $inner->where('entity_type', $entity['type'])
                            ->where('entity_id', $entity['id']);
                    });
                }
            })
            ->orderBy('created_at')
            ->get();
    }
}
