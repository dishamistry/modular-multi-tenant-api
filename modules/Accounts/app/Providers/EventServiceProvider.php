<?php

declare(strict_types=1);

namespace Modules\Accounts\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

/**
 * Event → listener mappings that belong to the Accounts module.
 */
final class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<string, array<int, string>>
     */
    protected $listen = [];

    /**
     * The application's own event service provider already registers Laravel's
     * email verification listener; don't register it a second time here.
     */
    protected function configureEmailVerification(): void {}
}
