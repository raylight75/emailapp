<?php

namespace App\Models;

use App\Enums\AiEvaluationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiEvaluation extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'incoming_email_id',
        'provider',
        'raw_response',
        'parsed_output',
        'confidence',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'raw_response' => 'array',
            'parsed_output' => 'array',
            'confidence' => 'float',
            'status' => AiEvaluationStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function incomingEmail(): BelongsTo
    {
        return $this->belongsTo(IncomingEmail::class);
    }
}
