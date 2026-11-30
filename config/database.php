<?php

use Illuminate\Support\Str;

/*
 * One connection per DB role/purpose. Every connection reads DB_<ROLE>_* and falls
 * back to DB_*, so a single credential works locally. Engine is switchable with
 * DB_DRIVER (or DB_<ROLE>_DRIVER). Add more connections with $connection('name').
 */
$connection = static function (string $role, array $override = []): array {
    $p = 'DB_'.strtoupper($role).'_';
    $driver = env($p.'DRIVER', env('DB_DRIVER', 'pgsql'));
    $isPg = $driver === 'pgsql';

    return array_merge([
        'driver' => $driver,
        'url' => env($p.'URL'),
        'host' => env($p.'HOST', env('DB_HOST', '127.0.0.1')),
        'port' => env($p.'PORT', env('DB_PORT', $isPg ? '5432' : '3306')),
        'database' => env($p.'DATABASE', env('DB_DATABASE', 'altanativ')),
        'username' => env($p.'USERNAME', env('DB_USERNAME', 'postgres')),
        'password' => env($p.'PASSWORD', env('DB_PASSWORD', '')),
        'charset' => $isPg ? 'utf8' : 'utf8mb4',
        'collation' => $isPg ? null : 'utf8mb4_unicode_ci',
        'prefix' => '',
        'prefix_indexes' => true,
        'search_path' => 'public',
        'sslmode' => env($p.'SSLMODE', env('DB_SSLMODE', 'prefer')),
        'strict' => true,
        'engine' => null,
    ], $override);
};

return [
    // Least privilege by default. Workers/scheduler set DB_CONNECTION=al_system;
    // migrate / alta:db:apply-sql use the owner role via --database=migrator.
    'default' => env('DB_CONNECTION', 'al_public'),

    'connections' => [
        // Request-scoped roles (separate login users / pools, see config/alta.php db_roles)
        'al_public' => $connection('public'),
        'al_vendor' => $connection('vendor'),
        'al_admin' => $connection('admin'),
        'al_system' => $connection('system'),

        // Schema owner (DDL, migrations). Never used by request handling.
        'migrator' => $connection('migrator'),

        // Outbox publishers: direct to primary (session advisory locks break transaction pooling)
        'publisher' => $connection('publisher'),

        // Read replica for reporting / vendor dashboards
        'replica' => $connection('replica'),

        // Tests
        'sqlite_memory' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true],
    ],

    'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true],

    'redis' => [
        'client' => env('REDIS_CLIENT', 'predis'),
        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'altanativ'), '_').'_'),
        ],
        'default' => [
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],
        'cache' => [
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
        ],
    ],
];
