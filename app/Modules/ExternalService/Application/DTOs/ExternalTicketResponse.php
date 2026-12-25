<?php

namespace App\Modules\ExternalService\Application\DTOs;

final readonly class ExternalTicketResponse
{
    /**
     * @param  array<string, mixed>|null  $body
     */
    public function __construct(
        public bool $successful,
        public ?int $httpStatus,
        public ?array $body,
        public ?string $reference,
        public ?string $errorMessage,
        public bool $transportFailure = false,
    ) {}

    public static function success(int $httpStatus, array $body, ?string $reference): self
    {
        return new self(true, $httpStatus, $body, $reference, null);
    }

    public static function httpFailure(?int $httpStatus, ?array $body, string $errorMessage): self
    {
        return new self(false, $httpStatus, $body, null, $errorMessage);
    }

    public static function transportFailure(string $errorMessage): self
    {
        return new self(false, null, null, null, $errorMessage, true);
    }
}
