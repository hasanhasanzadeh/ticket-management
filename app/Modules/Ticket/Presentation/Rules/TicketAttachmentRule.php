<?php

namespace App\Modules\Ticket\Presentation\Rules;

use App\Modules\Ticket\Application\Services\AttachmentInspector;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class TicketAttachmentRule implements ValidationRule
{
    public function __construct(private AttachmentInspector $inspector) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('The attachment must be a PDF or image file.');

            return;
        }

        if ($this->inspector->detect($value) === null) {
            $fail('The attachment must be a PDF or image (jpg, jpeg, png, webp).');
        }
    }
}
