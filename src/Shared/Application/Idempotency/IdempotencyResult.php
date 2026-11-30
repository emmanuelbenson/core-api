<?php

declare(strict_types=1);

namespace Alta\Shared\Application\Idempotency;

final readonly class IdempotencyResult
{
    public function __construct(
        public IdempotencyState $state,
        public string $id = '',
        public int $status = 0,
        public string $body = '',
    ) {}
}
