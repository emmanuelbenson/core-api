<?php

declare(strict_types=1);

namespace Alta\Shared\Application\Ports;

use Alta\Shared\Application\Idempotency\IdempotencyResult;

/** Scoped to actor + operation + key; payload hash mismatch is rejected (FR-API-002). */
interface IdempotencyStore
{
    public function begin(string $actorId, string $operation, string $key, string $payloadHash, int $lockSeconds = 60): IdempotencyResult;

    public function complete(string $id, int $status, string $body): void;

    /** Release a claim so the client can retry (used when the request did not succeed). */
    public function abandon(string $id): void;
}
