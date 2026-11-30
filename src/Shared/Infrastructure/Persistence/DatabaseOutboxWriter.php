<?php

declare(strict_types=1);

namespace Alta\Shared\Infrastructure\Persistence;

use Alta\Shared\Application\Ports\OutboxWriter;
use Alta\Shared\Infrastructure\Observability\CorrelationContext;
use Alta\Shared\Kernel\DomainEvent;
use Alta\Shared\Kernel\Uuid;
use Illuminate\Database\DatabaseManager;

final class DatabaseOutboxWriter implements OutboxWriter
{
    public function __construct(
        private readonly DatabaseManager $db,
        private readonly CorrelationContext $correlation,
    ) {}

    public function record(DomainEvent ...$events): void
    {
        $lanes = max(1, (int) config('alta.outbox_lanes', 16));
        $rows = [];
        foreach ($events as $e) {
            $rows[] = [
                'event_id' => Uuid::v7(),
                'aggregate_type' => $e->aggregateType(),
                'aggregate_id' => $e->aggregateId(),
                'aggregate_version' => $e->aggregateVersion(),
                'lane' => crc32($e->aggregateId()) % $lanes,
                'event_type' => $e->eventType(),
                'payload' => json_encode($e->payload(), JSON_THROW_ON_ERROR),
                'correlation_id' => (string) $this->correlation->get(),
                'created_at' => $e->occurredAt()->format('Y-m-d H:i:sP'),
            ];
        }

        if ($rows !== []) {
            $this->db->connection()->table('platform.outbox_events')->insert($rows);
        }
    }
}
