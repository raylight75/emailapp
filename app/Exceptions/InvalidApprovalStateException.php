<?php

namespace App\Exceptions;

use App\Enums\TaskDraftStatus;

class InvalidApprovalStateException extends DomainException
{
    public function __construct(
        string $message,
        private readonly TaskDraftStatus $currentStatus,
        private readonly string $attemptedAction,
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'invalid_approval_state';
    }

    public function statusCode(): int
    {
        return 409;
    }

    public function context(): array
    {
        return [
            'current_status' => $this->currentStatus->value,
            'attempted_action' => $this->attemptedAction,
        ];
    }
}
