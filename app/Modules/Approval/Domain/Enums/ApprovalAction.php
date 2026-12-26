<?php

namespace App\Modules\Approval\Domain\Enums;

enum ApprovalAction: string
{
    case Created = 'CREATED';
    case Approve = 'APPROVE';
    case Reject = 'REJECT';
    case ExternalSucceeded = 'EXTERNAL_SUCCEEDED';
    case ExternalFailed = 'EXTERNAL_FAILED';
}
