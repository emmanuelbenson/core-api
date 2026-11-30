<?php

declare(strict_types=1);

namespace Alta\Shared\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Applies the hand-written DDL (database/sql/*.sql) in file order. Never apply test/00_test_shim.sql on PG18. */
final class ApplySqlCommand extends Command
{
    protected $signature = 'alta:db:apply-sql {--path=database/sql} {--connection=migrator}';

    protected $description = 'Apply database/sql/*.sql in filename order';

    public function handle(): int
    {
        $dir = base_path((string) $this->option('path'));
        $files = glob($dir.'/*.sql') ?: [];
        sort($files, SORT_STRING);
        if ($files === []) {
            $this->warn("No .sql files in {$dir}");

            return self::SUCCESS;
        }

        $conn = DB::connection((string) $this->option('connection'));
        foreach ($files as $file) {
            if (str_contains(basename($file), 'test_shim')) {
                $this->warn('Skipping '.basename($file));

                continue;
            }
            $this->line('Applying '.basename($file));
            $conn->unprepared((string) file_get_contents($file));
        }

        return self::SUCCESS;
    }
}
