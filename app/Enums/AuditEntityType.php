<?php

namespace App\Enums;

enum AuditEntityType: string
{
    case IncomingEmail = 'incoming_email';
    case TaskDraft = 'task_draft';
    case AiEvaluation = 'ai_evaluation';
}
