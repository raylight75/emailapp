<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OverrideTaskDraftRequest;
use App\Http\Requests\RejectTaskDraftRequest;
use App\Http\Resources\TaskDraftResource;
use App\Models\TaskDraft;
use App\Services\TaskDraftApprovalService;
use App\Services\TaskDraftQueryService;
use Illuminate\Http\JsonResponse;

class TaskDraftController extends Controller
{
    public function __construct(
        private readonly TaskDraftQueryService $queryService,
        private readonly TaskDraftApprovalService $approvalService,
    ) {}

    public function show(TaskDraft $taskDraft): TaskDraftResource
    {
        $taskDraft = $this->queryService->findWithDetails($taskDraft->id);
        $auditLogs = $this->queryService->auditLogsFor($taskDraft);

        return new TaskDraftResource($taskDraft, $auditLogs);
    }

    public function approve(TaskDraft $taskDraft): TaskDraftResource
    {
        $updated = $this->approvalService->approve($taskDraft);

        return new TaskDraftResource($updated);
    }

    public function reject(RejectTaskDraftRequest $request, TaskDraft $taskDraft): TaskDraftResource
    {
        $updated = $this->approvalService->reject($taskDraft, $request->input('reason'));

        return new TaskDraftResource($updated);
    }

    public function override(OverrideTaskDraftRequest $request, TaskDraft $taskDraft): TaskDraftResource
    {
        $updated = $this->approvalService->override(
            $taskDraft,
            $request->changedFields(),
            $request->string('reason')->toString(),
        );

        return new TaskDraftResource($updated);
    }
}
