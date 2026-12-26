<?php

namespace App\Modules\ExternalService\Domain\Contracts;

use App\Modules\ExternalService\Application\DTOs\ExternalTicketPayload;
use App\Modules\ExternalService\Application\DTOs\ExternalTicketResponse;

interface ExternalTicketGatewayInterface
{
    public function send(ExternalTicketPayload $payload, string $idempotencyKey): ExternalTicketResponse;
}
