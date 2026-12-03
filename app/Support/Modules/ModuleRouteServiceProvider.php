<?php

declare(strict_types=1);

namespace App\Support\Modules;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Config;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromUnwantedDomains;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider;

/**
 * Registers a module's versioned, tenant-only API routes.
 *
 * For every version in config/api.php that the module has a route file for
 * (e.g. modules/Accounts/routes/v1.php), the routes are served under
 * /api/{version}/{prefix} and named api.{version}.{prefix}.{action}.
 */
abstract class ModuleRouteServiceProvider extends RouteServiceProvider
{
    /**
     * The module's name, as in its module.json (e.g. "Accounts").
     */
    protected string $module;

    /**
     * The module's URL segment and route-name segment (e.g. "accounts").
     */
    protected string $prefix;

    public function map(): void
    {
        foreach (array_keys(Config::array('api.versions')) as $version) {
            $routeFile = module_path($this->module, "routes/{$version}.php");

            if (! File::exists($routeFile)) {
                continue;
            }

            Route::middleware([
                'tenant',
                'api',
                InitializeTenancyByDomain::class,
                PreventAccessFromUnwantedDomains::class,
                ...$this->middleware(),
            ])
                ->prefix("api/{$version}/{$this->prefix}")
                ->name("api.{$version}.{$this->prefix}.")
                ->group($routeFile);
        }
    }

    /**
     * Extra middleware for every route in the module, e.g. ['throttle:orders'].
     *
     * @return list<string>
     */
    protected function middleware(): array
    {
        return [];
    }
}
