<?php

/* Storage is behind adapters; buckets map to SDD 10.7 (quarantine, processed, private). */
$s3 = static fn (string $bucketEnv): array => [
    'driver' => 's3',
    'key' => env('AWS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    'bucket' => env($bucketEnv),
    'endpoint' => env('AWS_ENDPOINT'),
    'use_path_style_endpoint' => (bool) env('AWS_USE_PATH_STYLE_ENDPOINT', false),
    'throw' => true,
];

return [
    'default' => env('FILESYSTEM_DISK', 'local'),
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'serve' => false, 'throw' => true],
        'quarantine' => $s3('S3_BUCKET_QUARANTINE'),
        'processed' => $s3('S3_BUCKET_PROCESSED'),
        'private' => $s3('S3_BUCKET_PRIVATE'),
    ],
];
