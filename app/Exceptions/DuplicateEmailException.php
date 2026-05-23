<?php

namespace App\Exceptions;

class DuplicateEmailException extends DomainException
{
    public function __construct(string $hash)
    {
        parent::__construct('An email with the same content has already been processed.');
        $this->hash = $hash;
    }

    private string $hash;

    public function errorCode(): string
    {
        return 'duplicate_email';
    }

    public function statusCode(): int
    {
        return 409;
    }

    public function context(): array
    {
        return ['hash' => $this->hash];
    }
}
