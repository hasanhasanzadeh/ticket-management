<?php

namespace App\Modules\ExternalService\Presentation\Http\Requests;

use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;

class IndexFailedDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewFailedDeliveries', Ticket::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
