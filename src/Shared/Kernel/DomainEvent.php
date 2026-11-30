<?php

declare(strict_types=1);

namespace Alta\Shared\Kernel;

use DateTimeImmutable;

/** Named Module.Fact in the past tense. Payload carries ids and versions, not personal data (FR-SEC-009). */
interface DomainEvent
{
    public function eventType(): string;

    public function aggregateType(): string;

    public function aggregateId(): string;

    public function aggregateVersion(): int;

    /** @return array<string, mixed> */
    public function payload(): array;

    public function occurredAt(): DateTimeImmutable;
}
