<?php

declare(strict_types=1);

namespace Alta\Shared\Infrastructure\Persistence;

use Alta\Shared\Application\Ports\DatabaseSessionContext;
use Alta\Shared\Kernel\Actor;
use Illuminate\Database\DatabaseManager;

/**
 * Transaction-local settings read by RLS policies (SDD 6.6). No SET ROLE; PgBouncer
 * transaction-mode safe. No-op on engines without custom settings.
 */
final class PostgresSessionContext implements DatabaseSessionContext
{
    public function __construct(private readonly DatabaseManager $db) {}

    public function apply(Actor $actor): void
    {
        $conn = $this->db->connection();
        if ($conn->getDriverName() !== 'pgsql') {
            return;
        }

        $settings = [
            'app.user_id' => $actor->userId,
            'app.vendor_id' => $actor->vendorId,
            'app.customer_id' => $actor->customerId,
            'app.market_ids' => implode(',', $actor->marketIds),
            'app.cart_token_hash' => $actor->cartTokenHash,
        ];

        $sql = 'select '.implode(', ', array_fill(0, count($settings), 'set_config(?, ?, true)'));
        $bindings = [];
        foreach ($settings as $key => $value) {
            $bindings[] = $key;
            $bindings[] = $value ?? '';
        }
        $conn->select($sql, $bindings);
    }
}
