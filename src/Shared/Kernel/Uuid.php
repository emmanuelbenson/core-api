<?php

declare(strict_types=1);

namespace Alta\Shared\Kernel;

use Ramsey\Uuid\Uuid as Ramsey;

final class Uuid
{
    /** UUIDv7, generated in the application before insert (ADR-003). */
    public static function v7(): string
    {
        return Ramsey::uuid7()->toString();
    }

    public static function isValid(string $value): bool
    {
        return Ramsey::isValid($value);
    }
}
