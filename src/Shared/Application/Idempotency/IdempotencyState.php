<?php

declare(strict_types=1);

namespace Alta\Shared\Application\Idempotency;

enum IdempotencyState
{
    case New;
    case Replay;
    case InProgress;
    case Mismatch;
}
