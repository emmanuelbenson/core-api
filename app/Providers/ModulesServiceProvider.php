<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

/** Registers one provider per module listed in config/modules.php. */
final class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach (array_keys(Config::array('modules')) as $module) {
            $this->app->register("Alta\\Modules\\{$module}\\{$module}ServiceProvider");
        }
    }
}
