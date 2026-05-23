<?php

namespace App\Services;

use App\Contracts\TaskDraftGeneratorInterface;
use App\Data\IncomingEmailData;
use App\Enums\AiEvaluationStatus;
use App\Enums\AuditEntityType;
use App\Enums\IncomingEmailStatus;
use App\Enums\TaskDraftStatus;
use App\Exceptions\AiProviderException;
use App\Exceptions\DomainException;
use App\Exceptions\DuplicateEmailException;
use App\Exceptions\EmailTooVagueException;
use App\Exceptions\MissingAiFieldsException;
use App\Models\AiEvaluation;
use App\Models\IncomingEmail;
use App\Models\TaskDraft;
use App\Services\Ai\MockAiTaskDraftGenerator;
use Illuminate\Support\Facades\DB;
use Throwable;

class IncomingEmailIngestionService
{
    public function __construct(
        private readonly TaskDraftGeneratorInterface $taskDraftGenerator,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function ingest(IncomingEmailData $emailData): TaskDraft
    {
        $hash = $emailData->contentHash();

        if ($this->isDuplicate($hash, $emailData->externalMessageId)) {
            throw new DuplicateEmailException($hash);
        }

        $incomingEmail = DB::transaction(function () use ($emailData, $hash): IncomingEmail {
            $email = IncomingEmail::query()->create([
                'external_message_id' => $emailData->externalMessageId,
                'from_email' => $emailData->from,
                'subject' => $emailData->subject,
                'body' => $emailData->body,
                'hash' => $hash,
                'status' => IncomingEmailStatus::Received,
            ]);

            $this->auditLogService->log(
                AuditEntityType::IncomingEmail,
                $email->id,
                'email.received',
                ['from' => $email->from_email],
            );

            return $email;
        });

        try {
            return DB::transaction(function () use ($emailData, $incomingEmail): TaskDraft {
                $draftData = $this->taskDraftGenerator->generateFromEmail($emailData);

                $evaluation = $this->persistSuccessfulEvaluation(
                    $incomingEmail,
                    $draftData->toArray(),
                    $draftData->confidence,
                );

                $taskDraft = TaskDraft::query()->create([
                    'incoming_email_id' => $incomingEmail->id,
                    ...$draftData->toArray(),
                    'status' => TaskDraftStatus::Pending,
                ]);

                $incomingEmail->update(['status' => IncomingEmailStatus::Processed]);

                $this->auditLogService->log(
                    AuditEntityType::AiEvaluation,
                    $evaluation->id,
                    'ai.evaluation.completed',
                    ['confidence' => $draftData->confidence],
                );

                $this->auditLogService->log(
                    AuditEntityType::TaskDraft,
                    $taskDraft->id,
                    'task_draft.created',
                    ['status' => TaskDraftStatus::Pending->value],
                );

                return $taskDraft->load(['incomingEmail', 'incomingEmail.aiEvaluations']);
            });
        } catch (AiProviderException|EmailTooVagueException|MissingAiFieldsException $exception) {
            DB::transaction(function () use ($incomingEmail, $exception): void {
                $this->persistFailedEvaluation($incomingEmail, $exception);
                $incomingEmail->update(['status' => IncomingEmailStatus::Failed]);
            });

            throw $exception;
        } catch (DomainException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new AiProviderException(
                'Unexpected error while generating task draft: '.$exception->getMessage(),
                0,
                $exception,
            );
        }
    }

    private function isDuplicate(string $hash, ?string $externalMessageId): bool
    {
        if ($externalMessageId !== null && IncomingEmail::query()->where('external_message_id', $externalMessageId)->exists()) {
            return true;
        }

        return IncomingEmail::query()->where('hash', $hash)->exists();
    }

    /**
     * @param  array<string, mixed>  $parsedOutput
     */
    private function persistSuccessfulEvaluation(IncomingEmail $incomingEmail, array $parsedOutput, float $confidence): AiEvaluation
    {
        $provider = $this->taskDraftGenerator instanceof MockAiTaskDraftGenerator
            ? $this->taskDraftGenerator->providerName()
            : 'external';

        return AiEvaluation::query()->create([
            'incoming_email_id' => $incomingEmail->id,
            'provider' => $provider,
            'raw_response' => ['source' => 'mock', 'parsed' => $parsedOutput],
            'parsed_output' => $parsedOutput,
            'confidence' => $confidence,
            'status' => AiEvaluationStatus::Success,
        ]);
    }

    private function persistFailedEvaluation(IncomingEmail $incomingEmail, DomainException $exception): void
    {
        $provider = $this->taskDraftGenerator instanceof MockAiTaskDraftGenerator
            ? $this->taskDraftGenerator->providerName()
            : 'external';

        $evaluation = AiEvaluation::query()->create([
            'incoming_email_id' => $incomingEmail->id,
            'provider' => $provider,
            'raw_response' => null,
            'parsed_output' => [],
            'confidence' => 0,
            'status' => AiEvaluationStatus::Failed,
            'error_message' => $exception->getMessage(),
        ]);

        $this->auditLogService->log(
            AuditEntityType::AiEvaluation,
            $evaluation->id,
            'ai.evaluation.failed',
            ['error' => $exception->errorCode()],
        );
    }
}
