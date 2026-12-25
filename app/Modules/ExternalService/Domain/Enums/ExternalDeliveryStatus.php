<?php

namespace App\Modules\ExternalService\Domain\Enums;

enum ExternalDeliveryStatus: string
{
    case Pending = 'PENDING';
    case Processing = 'PROCESSING';
    case Sent = 'SENT';
    case Failed = 'FAILED';
}
