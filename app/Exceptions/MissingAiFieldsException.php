<?php

namespace App\Exceptions;

class MissingAiFieldsException extends DomainException
{
    /**
     * @param  list<string>  $fields
     */
    public function __construct(array $fields)
    {
        parent::__construct('AI evaluation did not return all mandatory task fields.');
        $this->fields = $fields;
    }

    /** @var list<string> */
    private array $fields;

    public function errorCode(): string
    {
        return 'missing_ai_fields';
    }

    public function statusCode(): int
    {
        return 422;
    }

    public function context(): array
    {
        return ['missing_fields' => $this->fields];
    }
}
