<?php

declare(strict_types=1);

namespace Alta\Modules\Reporting;

use Alta\Shared\Infrastructure\ModuleServiceProvider;

final class ReportingServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Reporting';
    }

    public function register(): void
    {
        // Bind this module's ports to adapters, e.g.:
        // $this->app->bind(Application\Ports\XRepository::class, Infrastructure\Persistence\PgXRepository::class);
    }
}
