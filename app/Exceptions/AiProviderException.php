<?php

namespace App\Exceptions;

class AiProviderException extends DomainException
{
    public function errorCode(): string
    {
        return 'ai_provider_failure';
    }

    public function statusCode(): int
    {
        return 502;
    }
}
