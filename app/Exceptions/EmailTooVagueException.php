<?php

namespace App\Exceptions;

class EmailTooVagueException extends DomainException
{
    public function errorCode(): string
    {
        return 'email_too_vague';
    }

    public function statusCode(): int
    {
        return 422;
    }
}
