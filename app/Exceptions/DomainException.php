<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

abstract class DomainException extends Exception
{
    abstract public function errorCode(): string;

    abstract public function statusCode(): int;

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return [];
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'error' => $this->errorCode(),
            'message' => $this->getMessage(),
            'context' => $this->context(),
        ], $this->statusCode());
    }
}
