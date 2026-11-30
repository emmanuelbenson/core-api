<?php

declare(strict_types=1);

namespace Alta\Shared\Infrastructure\Observability;

use Alta\Shared\Kernel\CorrelationId;

final class CorrelationContext
{
    private ?CorrelationId $id = null;

    public function set(CorrelationId $id): void
    {
        $this->id = $id;
    }

    public function get(): CorrelationId
    {
        return $this->id ??= CorrelationId::generate();
    }
}
