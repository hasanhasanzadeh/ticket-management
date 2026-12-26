<?php

namespace App\Modules\Ticket\Application\DTOs;

use Illuminate\Http\UploadedFile;

final readonly class CreateTicketData
{
    public function __construct(
        public int $userId,
        public string $title,
        public string $description,
        public UploadedFile $attachment,
    ) {}
}
