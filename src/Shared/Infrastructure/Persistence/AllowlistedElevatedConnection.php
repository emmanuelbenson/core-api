<?php

declare(strict_types=1);

namespace Alta\Shared\Infrastructure\Persistence;

use Alta\Shared\Application\Ports\ActorContext;
use Alta\Shared\Application\Ports\DatabaseSessionContext;
use Alta\Shared\Application\Ports\ElevatedConnection;
use Alta\Shared\Infrastructure\Observability\CorrelationContext;
use Alta\Shared\Kernel\Clock;
use Alta\Shared\Kernel\Uuid;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Config;
use RuntimeException;

final class AllowlistedElevatedConnection implements ElevatedConnection
{
    public function __construct(
        private readonly DatabaseManager $db,
        private readonly ActorContext $actors,
        private readonly DatabaseSessionContext $context,
        private readonly CorrelationContext $correlation,
        private readonly Clock $clock,
    ) {}

    public function run(string $handler, callable $work): mixed
    {
        if (! in_array($handler, Config::array('alta.elevated_handlers'), true)) {
            throw new RuntimeException("Handler '{$handler}' is not allowed to use the elevated connection.");
        }

        $role = (string) config('alta.db_roles.system');
        $previous = $this->db->getDefaultConnection();
        $this->db->setDefaultConnection($role);

        try {
            return $this->db->connection($role)->transaction(function () use ($handler, $work) {
                $actor = $this->actors->current();
                $this->context->apply($actor);
                $this->db->connection()->table('audit.elevated_connection_uses')->insert([
                    'id' => Uuid::v7(),
                    'handler' => $handler,
                    'actor_type' => $actor->type->value,
                    'actor_id' => $actor->userId,
                    'correlation_id' => (string) $this->correlation->get(),
                    'used_at' => $this->clock->now()->format('Y-m-d H:i:sP'),
                ]);

                return $work();
            });
        } finally {
            $this->db->setDefaultConnection($previous);
        }
    }
}
