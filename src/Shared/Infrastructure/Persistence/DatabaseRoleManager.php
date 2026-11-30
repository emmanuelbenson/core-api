<?php

declare(strict_types=1);

namespace Alta\Shared\Infrastructure\Persistence;

use Illuminate\Database\DatabaseManager;
use InvalidArgumentException;

/** Selects the DB connection (role) for the current request audience. */
final class DatabaseRoleManager
{
    private ?string $original = null;

    public function __construct(private readonly DatabaseManager $db) {}

    public function use(string $audience): string
    {
        $connection = config("alta.db_roles.{$audience}")
            ?? throw new InvalidArgumentException("No database role mapped for audience '{$audience}'.");

        $this->original ??= $this->db->getDefaultConnection();
        $this->db->setDefaultConnection($connection);

        return $connection;
    }

    public function reset(): void
    {
        if ($this->original !== null) {
            $this->db->setDefaultConnection($this->original);
            $this->original = null;
        }
    }
}
