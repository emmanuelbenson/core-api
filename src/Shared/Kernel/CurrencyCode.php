<?php

declare(strict_types=1);

namespace Alta\Shared\Kernel;

use InvalidArgumentException;

final readonly class CurrencyCode implements \Stringable
{
    private function __construct(public string $value) {}

    public static function of(string $code): self
    {
        $code = strtoupper($code);
        if (! preg_match('/^[A-Z]{3}$/', $code)) {
            throw new InvalidArgumentException("Invalid currency code: {$code}");
        }

        return new self($code);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
