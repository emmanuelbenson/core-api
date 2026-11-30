<?php

declare(strict_types=1);

namespace Alta\Shared\Application\Ports;

use Alta\Shared\Kernel\Actor;

interface ActorContext
{
    public function current(): Actor;

    public function set(Actor $actor): void;
}
