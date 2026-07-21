<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class AiTutorException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $httpStatus = 503,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus, $previous);
    }
}
