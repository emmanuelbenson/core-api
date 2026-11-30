<?php

declare(strict_types=1);

namespace Alta\Shared\Kernel;

final readonly class Result
{
    private function __construct(private bool $ok, private mixed $value) {}

    public static function ok(mixed $value = null): self
    {
        return new self(true, $value);
    }

    public static function err(mixed $error): self
    {
        return new self(false, $error);
    }

    public function isOk(): bool
    {
        return $this->ok;
    }

    public function value(): mixed
    {
        return $this->ok ? $this->value : throw new \LogicException('Result is an error.');
    }

    public function error(): mixed
    {
        return ! $this->ok ? $this->value : throw new \LogicException('Result is ok.');
    }
}
