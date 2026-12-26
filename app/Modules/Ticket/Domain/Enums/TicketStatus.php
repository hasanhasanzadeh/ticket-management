<?php

namespace App\Modules\Ticket\Domain\Enums;

enum TicketStatus: string
{
    case PendingLevel1 = 'PENDING_LEVEL_1';
    case PendingLevel2 = 'PENDING_LEVEL_2';
    case PendingWebService = 'PENDING_WEB_SERVICE';
    case WebServiceFailed = 'WEB_SERVICE_FAILED';
    case Completed = 'COMPLETED';
    case Rejected = 'REJECTED';

    public function isPendingApproval(): bool
    {
        return $this === self::PendingLevel1 || $this === self::PendingLevel2;
    }

    public function isTerminal(): bool
    {
        return $this === self::Completed || $this === self::Rejected;
    }
}
