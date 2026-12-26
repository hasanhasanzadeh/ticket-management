<?php

namespace App\Modules\Ticket\Domain\Models;

use App\Models\User;
use App\Modules\Approval\Domain\Models\TicketStatusHistory;
use App\Modules\ExternalService\Domain\Models\ExternalDelivery;
use App\Modules\ExternalService\Domain\Models\ExternalServiceLog;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'title',
    'description',
    'attachment',
    'attachment_original_name',
    'attachment_mime',
    'attachment_size',
])]
#[Hidden(['attachment'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'external_sent_at' => 'datetime',
            'next_retry_at' => 'datetime',
            'external_attempts' => 'integer',
            'attachment_size' => 'integer',
        ];
    }

    protected static function newFactory(): TicketFactory
    {
        return TicketFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(ExternalDelivery::class);
    }

    public function externalLogs(): HasMany
    {
        return $this->hasMany(ExternalServiceLog::class)->orderBy('attempt');
    }
}
