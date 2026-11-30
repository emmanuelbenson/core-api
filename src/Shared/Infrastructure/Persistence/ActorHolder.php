<?php

declare(strict_types=1);

namespace Alta\Shared\Infrastructure\Persistence;

use Alta\Shared\Application\Ports\ActorContext;
use Alta\Shared\Kernel\Actor;

final class ActorHolder implements ActorContext
{
    private ?Actor $actor = null;

    public function current(): Actor
    {
        return $this->actor ??= Actor::guest();
    }

    public function set(Actor $actor): void
    {
        $this->actor = $actor;
    }
}
