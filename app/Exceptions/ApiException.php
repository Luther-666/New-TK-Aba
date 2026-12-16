<?php

namespace App\Exceptions;

use RuntimeException;

class ApiException extends RuntimeException
{
    /**
     * @param array<int, array{field: string, message: string}> $errors
     */
    public function __construct(
        public readonly int $statusCode,
        string $message,
        public readonly array $errors = []
    ) {
        parent::__construct($message);
    }
}
