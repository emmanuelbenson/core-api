<?php

declare(strict_types=1);

namespace Alta\Shared\Infrastructure;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Base for module providers. Bind the module's ports to adapters in register().
 * Convention:
 *   Presentation/routes/{public,vendor,admin,webhooks}.php  -> /v1/{audience}/...
 *   Infrastructure/Persistence/Migrations                   -> module migrations
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    abstract protected function moduleName(): string;

    protected function modulePath(string $suffix = ''): string
    {
        return base_path('src/Modules/'.$this->moduleName().($suffix === '' ? '' : '/'.$suffix));
    }

    public function boot(): void
    {
        $migrations = $this->modulePath('Infrastructure/Persistence/Migrations');
        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }

        if ($this->app->routesAreCached()) {
            return;
        }

        foreach (['public', 'vendor', 'admin', 'webhooks'] as $audience) {
            $file = $this->modulePath("Presentation/routes/{$audience}.php");
            if (is_file($file)) {
                Route::middleware(array_filter(['api', "audience:{$audience}", $audience === 'webhooks' ? null : 'browser.guard']))
                    ->prefix("v1/{$audience}")
                    ->group($file);
            }
        }
    }
}
