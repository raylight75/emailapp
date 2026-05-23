<?php

namespace App\Contracts;

use App\Data\IncomingEmailData;
use App\Data\TaskDraftData;

interface TaskDraftGeneratorInterface
{
    public function generateFromEmail(IncomingEmailData $email): TaskDraftData;
}
