<?php

namespace App\Modules\ExternalService\Application\DTOs;

final readonly class ExternalTicketPayload
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(public array $data) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }
}
