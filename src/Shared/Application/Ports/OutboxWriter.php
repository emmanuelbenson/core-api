<?php

declare(strict_types=1);

namespace Alta\Shared\Application\Ports;

use Alta\Shared\Kernel\DomainEvent;

interface OutboxWriter
{
    /** Must be called inside the same transaction as the aggregate write (FR-ARCH-010). */
    public function record(DomainEvent ...$events): void;
}
