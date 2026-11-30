<?php

declare(strict_types=1);

namespace Alta\Shared\Kernel;

use InvalidArgumentException;

final readonly class IdempotencyKey implements \Stringable
{
    private function __construct(public string $value) {}

    public static function of(string $value): self
    {
        if (preg_match('/^[A-Za-z0-9\-_.:]{8,128}$/', $value) !== 1) {
            throw new InvalidArgumentException('Invalid idempotency key.');
        }

        return new self($value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
