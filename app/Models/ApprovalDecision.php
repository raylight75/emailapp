<?php

namespace App\Models;

use App\Enums\ApprovalAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalDecision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'task_draft_id',
        'action',
        'operator_note',
        'overridden_fields',
    ];

    protected function casts(): array
    {
        return [
            'action' => ApprovalAction::class,
            'overridden_fields' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function taskDraft(): BelongsTo
    {
        return $this->belongsTo(TaskDraft::class);
    }
}
