<?php

/* Redis carries work; durability is the transactional outbox (platform.outbox_events). */
return [
    'default' => env('QUEUE_CONNECTION', 'redis'),
    'connections' => [
        'sync' => ['driver' => 'sync'],
        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => 90,
            'block_for' => null,
            'after_commit' => true,
        ],
    ],
    // Queues by criticality (workers: critical | default | low, plus ev.{consumer}.{lane})
    'failed' => ['driver' => 'null'],
];
