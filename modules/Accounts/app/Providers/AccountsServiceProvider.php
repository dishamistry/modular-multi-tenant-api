<?php

declare(strict_types=1);

namespace Modules\Accounts\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Entry point of the Accounts module, listed in module.json.
 * The base class loads the module's migrations; we register its other providers.
 */
final class AccountsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Accounts';

    protected string $nameLower = 'accounts';

    /**
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];
}
