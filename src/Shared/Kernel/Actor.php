<?php

declare(strict_types=1);

namespace Alta\Shared\Kernel;

final readonly class Actor
{
    /** @param list<string> $marketIds */
    public function __construct(
        public ActorType $type,
        public ?string $userId = null,
        public ?string $customerId = null,
        public ?string $vendorId = null,
        public array $marketIds = [],
        public ?string $cartTokenHash = null,
    ) {}

    public static function guest(?string $cartTokenHash = null): self
    {
        return new self(ActorType::Guest, cartTokenHash: $cartTokenHash);
    }

    public static function system(): self
    {
        return new self(ActorType::System);
    }
}
