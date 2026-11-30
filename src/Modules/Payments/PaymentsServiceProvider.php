<?php

declare(strict_types=1);

namespace Alta\Modules\Payments;

use Alta\Shared\Infrastructure\ModuleServiceProvider;

final class PaymentsServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Payments';
    }

    public function register(): void
    {
        // Bind this module's ports to adapters, e.g.:
        // $this->app->bind(Application\Ports\XRepository::class, Infrastructure\Persistence\PgXRepository::class);
    }
}
