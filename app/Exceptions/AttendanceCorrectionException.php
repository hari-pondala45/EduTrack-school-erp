<?php

namespace App\Exceptions;

use RuntimeException;

class AttendanceCorrectionException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?string $field = null,
        int $code = 422,
    ) {
        parent::__construct($message, $code);
    }
}
