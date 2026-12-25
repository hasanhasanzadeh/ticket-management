<?php

namespace App\Modules\ExternalService\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExternalServiceLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'attempt' => $this->attempt,
            'status' => $this->status,
            'request_payload' => $this->request_payload,
            'response_payload' => $this->response_payload,
            'http_status' => $this->http_status,
            'error_message' => $this->error_message,
            'idempotency_key' => $this->idempotency_key,
            'created_at' => $this->created_at,
        ];
    }
}
