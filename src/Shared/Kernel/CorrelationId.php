<?php

declare(strict_types=1);

namespace Alta\Shared\Kernel;

final readonly class CorrelationId implements \Stringable
{
    private function __construct(public string $value) {}

    public static function generate(): self
    {
        return new self(Uuid::v7());
    }

    public static function fromHeader(?string $value): self
    {
        $value = $value === null ? '' : trim($value);

        return Uuid::isValid($value) ? new self($value) : self::generate();
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
