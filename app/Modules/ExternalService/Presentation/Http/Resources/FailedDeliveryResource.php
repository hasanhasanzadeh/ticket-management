<?php

namespace App\Modules\ExternalService\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FailedDeliveryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'title' => $this->ticket?->title,
            'ticket_status' => $this->ticket?->status?->value,
            'status' => $this->status?->value,
            'attempts' => $this->attempts,
            'next_retry_at' => $this->next_retry_at,
            'last_error' => $this->last_error,
            'updated_at' => $this->updated_at,
        ];
    }
}
