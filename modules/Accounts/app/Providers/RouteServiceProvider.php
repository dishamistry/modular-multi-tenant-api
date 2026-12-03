<?php

declare(strict_types=1);

namespace Modules\Accounts\Providers;

use App\Support\Modules\ModuleRouteServiceProvider;

/**
 * Serves modules/Accounts/routes/{version}.php at /api/{version}/accounts.
 */
final class RouteServiceProvider extends ModuleRouteServiceProvider
{
    protected string $module = 'Accounts';

    protected string $prefix = 'accounts';
}
