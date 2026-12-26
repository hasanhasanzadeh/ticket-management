<?php

namespace App\Modules\ExternalService\Domain\Models;

use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ticket_id',
    'attempt',
    'status',
    'request_payload',
    'response_payload',
    'http_status',
    'error_message',
    'idempotency_key',
])]
class ExternalServiceLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'http_status' => 'integer',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
