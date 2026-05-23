<?php

namespace App\Services;

use App\Enums\AuditEntityType;
use App\Models\AuditLog;

class AuditLogService
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function log(AuditEntityType $entityType, int $entityId, string $action, ?array $metadata = null): AuditLog
    {
        return AuditLog::query()->create([
            'entity_type' => $entityType->value,
            'entity_id' => $entityId,
            'action' => $action,
            'metadata' => $metadata,
        ]);
    }
}
