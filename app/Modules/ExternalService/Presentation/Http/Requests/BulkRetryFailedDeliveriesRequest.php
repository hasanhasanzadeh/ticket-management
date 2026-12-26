<?php

namespace App\Modules\ExternalService\Presentation\Http\Requests;

use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;

class BulkRetryFailedDeliveriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('retryFailedDeliveries', Ticket::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ticket_ids' => ['required', 'array', 'min:1', 'max:50'],
            'ticket_ids.*' => ['integer', 'distinct', 'exists:tickets,id'],
        ];
    }
}
