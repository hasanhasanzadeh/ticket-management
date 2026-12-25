<?php

namespace App\Modules\ExternalService\Domain\Models;

use App\Modules\ExternalService\Domain\Enums\ExternalDeliveryStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ticket_id',
    'idempotency_key',
    'status',
    'attempts',
    'next_retry_at',
    'locked_at',
    'sent_at',
    'last_error',
])]
class ExternalDelivery extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ExternalDeliveryStatus::class,
            'attempts' => 'integer',
            'next_retry_at' => 'datetime',
            'locked_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
