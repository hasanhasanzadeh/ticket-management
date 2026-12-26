<?php

namespace App\Modules\Ticket\Domain\Enums;

use App\Modules\User\Domain\Enums\UserRole;
use LogicException;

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

    public function canBeReviewedBy(UserRole $role): bool
    {
        return match ([$this, $role]) {
            [self::PendingLevel1, UserRole::AdminLevel1] => true,
            [self::PendingLevel2, UserRole::AdminLevel2] => true,
            default => false,
        };
    }

    public function nextAfterApproval(): self
    {
        return match ($this) {
            self::PendingLevel1 => self::PendingLevel2,
            self::PendingLevel2 => self::PendingWebService,
            default => throw new LogicException('Ticket status '.$this->value.' cannot be approved.'),
        };
    }
}
