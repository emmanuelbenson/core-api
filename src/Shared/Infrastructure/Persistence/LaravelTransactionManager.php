<?php

declare(strict_types=1);

namespace Alta\Shared\Infrastructure\Persistence;

use Alta\Shared\Application\Ports\ActorContext;
use Alta\Shared\Application\Ports\DatabaseSessionContext;
use Alta\Shared\Application\Ports\TransactionManager;
use Illuminate\Database\DatabaseManager;

final class LaravelTransactionManager implements TransactionManager
{
    public function __construct(
        private readonly DatabaseManager $db,
        private readonly ActorContext $actors,
        private readonly DatabaseSessionContext $context,
    ) {}

    public function run(callable $work): mixed
    {
        return $this->db->transaction(function () use ($work) {
            $this->context->apply($this->actors->current());

            return $work();
        });
    }
}
