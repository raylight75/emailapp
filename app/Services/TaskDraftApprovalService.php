<?php

namespace App\Services;

use App\Enums\ApprovalAction;
use App\Enums\AuditEntityType;
use App\Enums\TaskDraftStatus;
use App\Exceptions\InvalidApprovalStateException;
use App\Models\ApprovalDecision;
use App\Models\TaskDraft;
use Illuminate\Support\Facades\DB;

class TaskDraftApprovalService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function approve(TaskDraft $taskDraft): TaskDraft
    {
        return DB::transaction(function () use ($taskDraft): TaskDraft {
            $taskDraft = $this->refreshForUpdate($taskDraft);

            if ($taskDraft->status === TaskDraftStatus::Approved) {
                throw new InvalidApprovalStateException(
                    'Task draft has already been approved.',
                    $taskDraft->status,
                    'approve',
                );
            }

            if (! $taskDraft->canBeApproved()) {
                throw new InvalidApprovalStateException(
                    'Only pending or overridden drafts can be approved.',
                    $taskDraft->status,
                    'approve',
                );
            }

            $taskDraft->update([
                'status' => TaskDraftStatus::Approved,
                'approved_at' => now(),
            ]);

            $this->recordDecision($taskDraft, ApprovalAction::Approved);

            $this->auditLogService->log(
                AuditEntityType::TaskDraft,
                $taskDraft->id,
                'task_draft.approved',
            );

            return $taskDraft->fresh(['incomingEmail', 'incomingEmail.aiEvaluations', 'approvalDecisions']);
        });
    }

    public function reject(TaskDraft $taskDraft, ?string $reason = null): TaskDraft
    {
        return DB::transaction(function () use ($taskDraft, $reason): TaskDraft {
            $taskDraft = $this->refreshForUpdate($taskDraft);

            if ($taskDraft->status === TaskDraftStatus::Approved) {
                throw new InvalidApprovalStateException(
                    'Approved drafts cannot be rejected.',
                    $taskDraft->status,
                    'reject',
                );
            }

            if ($taskDraft->status === TaskDraftStatus::Rejected) {
                throw new InvalidApprovalStateException(
                    'Task draft has already been rejected.',
                    $taskDraft->status,
                    'reject',
                );
            }

            $taskDraft->update(['status' => TaskDraftStatus::Rejected]);

            $this->recordDecision($taskDraft, ApprovalAction::Rejected, $reason);

            $this->auditLogService->log(
                AuditEntityType::TaskDraft,
                $taskDraft->id,
                'task_draft.rejected',
                ['reason' => $reason],
            );

            return $taskDraft->fresh(['incomingEmail', 'incomingEmail.aiEvaluations', 'approvalDecisions']);
        });
    }

    /**
     * @param  array<string, mixed>  $changedFields
     */
    public function override(TaskDraft $taskDraft, array $changedFields, string $reason): TaskDraft
    {
        return DB::transaction(function () use ($taskDraft, $changedFields, $reason): TaskDraft {
            $taskDraft = $this->refreshForUpdate($taskDraft);

            if ($taskDraft->status === TaskDraftStatus::Approved) {
                throw new InvalidApprovalStateException(
                    'Approved drafts cannot be overridden.',
                    $taskDraft->status,
                    'override',
                );
            }

            if ($taskDraft->status === TaskDraftStatus::Rejected) {
                throw new InvalidApprovalStateException(
                    'Rejected drafts cannot be overridden.',
                    $taskDraft->status,
                    'override',
                );
            }

            $allowed = [
                'type',
                'title',
                'summary',
                'priority',
                'suggested_project',
                'suggested_team',
                'suggested_next_action',
                'missing_information',
            ];

            $updates = array_intersect_key($changedFields, array_flip($allowed));
            $updates['status'] = TaskDraftStatus::Overridden;

            $taskDraft->update($updates);

            $this->recordDecision($taskDraft, ApprovalAction::Overridden, $reason, $updates);

            $this->auditLogService->log(
                AuditEntityType::TaskDraft,
                $taskDraft->id,
                'task_draft.overridden',
                ['fields' => array_keys($updates), 'reason' => $reason],
            );

            return $taskDraft->fresh(['incomingEmail', 'incomingEmail.aiEvaluations', 'approvalDecisions']);
        });
    }

    private function refreshForUpdate(TaskDraft $taskDraft): TaskDraft
    {
        return TaskDraft::query()->lockForUpdate()->findOrFail($taskDraft->id);
    }

    private function recordDecision(
        TaskDraft $taskDraft,
        ApprovalAction $action,
        ?string $note = null,
        ?array $overriddenFields = null,
    ): ApprovalDecision {
        return ApprovalDecision::query()->create([
            'task_draft_id' => $taskDraft->id,
            'action' => $action,
            'operator_note' => $note,
            'overridden_fields' => $overriddenFields,
        ]);
    }
}
