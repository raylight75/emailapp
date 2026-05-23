<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIncomingEmailRequest;
use App\Http\Resources\TaskDraftResource;
use App\Services\IncomingEmailIngestionService;
use Illuminate\Http\JsonResponse;

class IncomingEmailController extends Controller
{
    public function __construct(
        private readonly IncomingEmailIngestionService $ingestionService,
    ) {}

    public function store(StoreIncomingEmailRequest $request): JsonResponse
    {
        $taskDraft = $this->ingestionService->ingest($request->toData());

        return (new TaskDraftResource($taskDraft))
            ->response()
            ->setStatusCode(201);
    }
}
