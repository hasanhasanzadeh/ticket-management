<?php

namespace App\Exceptions;

use RuntimeException;

final class BusinessException extends RuntimeException
{
    public function __construct(
        string                $message,
        public readonly int   $statusCode = 409,
        public readonly array $errors = []
    )
    {
        parent::__construct($message);
    }
}
