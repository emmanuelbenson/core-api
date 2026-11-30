<?php

declare(strict_types=1);

namespace Alta\Shared\Infrastructure\Time;

use Alta\Shared\Kernel\Clock;
use DateTimeImmutable;
use DateTimeZone;

final class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
