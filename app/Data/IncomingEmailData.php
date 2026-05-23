<?php

namespace App\Data;

readonly class IncomingEmailData
{
    public function __construct(
        public string $from,
        public string $subject,
        public string $body,
        public ?string $externalMessageId = null,
    ) {}

    public function contentHash(): string
    {
        return hash('sha256', implode('|', [
            strtolower(trim($this->from)),
            trim($this->subject),
            trim($this->body),
        ]));
    }
}
