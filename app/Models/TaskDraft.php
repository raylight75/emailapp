<?php

namespace App\Models;

use App\Enums\TaskDraftStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaskDraft extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'incoming_email_id',
        'type',
        'title',
        'summary',
        'priority',
        'suggested_project',
        'suggested_team',
        'confidence',
        'missing_information',
        'suggested_next_action',
        'status',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'missing_information' => 'array',
            'confidence' => 'float',
            'status' => TaskDraftStatus::class,
            'approved_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function incomingEmail(): BelongsTo
    {
        return $this->belongsTo(IncomingEmail::class);
    }

    public function approvalDecisions(): HasMany
    {
        return $this->hasMany(ApprovalDecision::class);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [
            TaskDraftStatus::Approved,
            TaskDraftStatus::Rejected,
        ], true);
    }

    public function canBeApproved(): bool
    {
        return in_array($this->status, [
            TaskDraftStatus::Pending,
            TaskDraftStatus::Overridden,
        ], true);
    }
}
