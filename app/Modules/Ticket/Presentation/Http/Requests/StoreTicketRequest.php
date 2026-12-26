<?php

namespace App\Modules\Ticket\Presentation\Http\Requests;

use App\Modules\Ticket\Domain\Models\Ticket;
use App\Modules\Ticket\Presentation\Rules\TicketAttachmentRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Ticket::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'attachment' => ['required', 'file', 'max:5120', app(TicketAttachmentRule::class)],
            'status' => ['prohibited'],
            'user_id' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attachment.required' => 'A PDF or image attachment is required.',
            'attachment.file' => 'The attachment must be a PDF or image file.',
            'attachment.max' => 'The attachment must not be larger than 5 MB.',
        ];
    }
}
