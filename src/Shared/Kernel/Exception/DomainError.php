<?php

declare(strict_types=1);

namespace Alta\Shared\Kernel\Exception;

use RuntimeException;

/** Business error with a stable machine code (SDD 11.3). Message is safe to display. */
class DomainError extends RuntimeException
{
    /** @param list<array<string, mixed>> $details */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $httpStatus = 409,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }
}
