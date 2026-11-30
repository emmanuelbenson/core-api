<?php

declare(strict_types=1);

namespace Alta\Shared\Kernel;

use DateTimeImmutable;

interface Clock
{
    /** Always UTC. */
    public function now(): DateTimeImmutable;
}
