<?php

declare(strict_types=1);

namespace Alta\Shared\Infrastructure\Persistence;

use Alta\Shared\Application\Idempotency\IdempotencyResult;
use Alta\Shared\Application\Idempotency\IdempotencyState;
use Alta\Shared\Application\Ports\IdempotencyStore;
use Alta\Shared\Kernel\Clock;
use Alta\Shared\Kernel\Uuid;
use DateInterval;
use Illuminate\Database\DatabaseManager;
use RuntimeException;

/**
 * Backed by platform.idempotency_keys. Insert-first claim; a unique violation means the key exists.
 * Assumes status values 'in_progress' | 'completed' (verify against the DDL CHECK).
 */
final class DatabaseIdempotencyStore implements IdempotencyStore
{
    private const TABLE = 'platform.idempotency_keys';

    public function __construct(private readonly DatabaseManager $db, private readonly Clock $clock) {}

    public function begin(string $actorId, string $operation, string $key, string $payloadHash, int $lockSeconds = 60): IdempotencyResult
    {
        $t = $this->db->connection()->table(self::TABLE);
        $now = $this->clock->now();
        $id = Uuid::v7();

        $inserted = $t->insertOrIgnore([
            'id' => $id,
            'actor_id' => $actorId,
            'operation' => $operation,
            'idempotency_key' => $key,
            'payload_hash' => $payloadHash,
            'status' => 'in_progress',
            'locked_until' => $this->fmt($now->add(new DateInterval("PT{$lockSeconds}S"))),
            'created_at' => $this->fmt($now),
            'expires_at' => $this->fmt($now->add(new DateInterval('PT24H'))),
        ]);
        if ($inserted === 1) {
            return new IdempotencyResult(IdempotencyState::New, $id);
        }

        $row = $this->db->connection()->table(self::TABLE)
            ->where(['actor_id' => $actorId, 'operation' => $operation, 'idempotency_key' => $key])
            ->first();
        if ($row === null) {
            throw new RuntimeException('Idempotency row vanished between insert and read.');
        }
        if ($row->payload_hash !== $payloadHash) {
            return new IdempotencyResult(IdempotencyState::Mismatch);
        }
        if ($row->status === 'completed') {
            return new IdempotencyResult(IdempotencyState::Replay, (string) $row->id, (int) $row->response_status, (string) $row->response_body);
        }

        // Reclaim a stale lock atomically; otherwise another request is still running.
        $reclaimed = $this->db->connection()->table(self::TABLE)
            ->where('id', $row->id)->where('status', 'in_progress')->where('locked_until', '<=', $this->fmt($now))
            ->update(['locked_until' => $this->fmt($now->add(new DateInterval("PT{$lockSeconds}S")))]);

        return $reclaimed === 1
            ? new IdempotencyResult(IdempotencyState::New, (string) $row->id)
            : new IdempotencyResult(IdempotencyState::InProgress, (string) $row->id);
    }

    public function complete(string $id, int $status, string $body): void
    {
        $this->db->connection()->table(self::TABLE)->where('id', $id)
            ->update(['status' => 'completed', 'response_status' => $status, 'response_body' => $body]);
    }

    public function abandon(string $id): void
    {
        $this->db->connection()->table(self::TABLE)->where('id', $id)->where('status', 'in_progress')->delete();
    }

    private function fmt(\DateTimeImmutable $d): string
    {
        return $d->format('Y-m-d H:i:sP');
    }
}
