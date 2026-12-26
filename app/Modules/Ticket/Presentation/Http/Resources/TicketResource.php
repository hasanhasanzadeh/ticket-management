<?php

namespace App\Modules\Ticket\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status?->value,
            'rejection_reason' => $this->rejection_reason,
            'attachment' => [
                'original_name' => $this->attachment_original_name,
                'mime' => $this->attachment_mime,
                'size' => $this->attachment_size,
                'download_url' => url('/api/v1/tickets/'.$this->id.'/attachment'),
            ],
            'external_sent_at' => $this->external_sent_at,
            'external_attempts' => $this->external_attempts,
            'next_retry_at' => $this->next_retry_at,
            'external_reference' => $this->external_reference,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
