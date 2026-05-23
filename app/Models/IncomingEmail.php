<?php

namespace App\Models;

use App\Enums\IncomingEmailStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class IncomingEmail extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'external_message_id',
        'from_email',
        'subject',
        'body',
        'hash',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => IncomingEmailStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function taskDraft(): HasOne
    {
        return $this->hasOne(TaskDraft::class);
    }

    public function aiEvaluations(): HasMany
    {
        return $this->hasMany(AiEvaluation::class);
    }
}
