<?php

declare(strict_types=1);

namespace Alta\Shared\Application\Ports;

use Alta\Shared\Kernel\Actor;

interface DatabaseSessionContext
{
    /** Apply transaction-local identity settings for RLS. Call inside a transaction. */
    public function apply(Actor $actor): void;
}
