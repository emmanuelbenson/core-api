<?php

declare(strict_types=1);

namespace Alta\Modules\Catalogue;

use Alta\Shared\Infrastructure\ModuleServiceProvider;

final class CatalogueServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Catalogue';
    }

    public function register(): void
    {
        // Bind this module's ports to adapters, e.g.:
        // $this->app->bind(Application\Ports\XRepository::class, Infrastructure\Persistence\PgXRepository::class);
    }
}
