<?php

declare(strict_types=1);

namespace App\Providers;

use Stancl\Tenancy\Jobs;
use Stancl\Tenancy\Events;
use Stancl\Tenancy\Listeners;
use Stancl\Tenancy\Middleware;
use Stancl\JobPipeline\JobPipeline;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;
use Illuminate\Contracts\Http\Kernel as HttpKernel;

/**
 * Wires the tenant lifecycle: what happens when a tenant is created or
 * deleted, and when tenancy starts or ends for a request.
 */
final class TenancyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->bootEvents();
        $this->mapRoutes();
        $this->makeTenancyMiddlewareHighestPriority();
    }

    /**
     * @return array<class-string, list<mixed>>
     */
    private function events(): array
    {
        return [
            // Creating a tenant: create its database, then run the tenant migrations.
            Events\TenantCreated::class => [
                JobPipeline::make([
                    Jobs\CreateDatabase::class,
                    Jobs\MigrateDatabase::class,
                ])->send(fn (Events\TenantCreated $event) => $event->tenant)
                    ->shouldBeQueued(false),
            ],

            // Deleting a tenant: remove its domains and stored files first, then its database.
            Events\DeletingTenant::class => [
                JobPipeline::make([
                    Jobs\DeleteDomains::class,
                    Jobs\DeleteTenantStorage::class,
                ])
                    ->send(fn (Events\DeletingTenant $event) => $event->tenant)
                    ->shouldBeQueued(false),
            ],
            Events\TenantDeleted::class => [
                JobPipeline::make([Jobs\DeleteDatabase::class])
                    ->send(fn (Events\TenantDeleted $event) => $event->tenant)
                    ->shouldBeQueued(false),
            ],

            // Switching Laravel into and out of a tenant's context.
            Events\TenancyInitialized::class => [Listeners\BootstrapTenancy::class],
            Events\TenancyEnded::class => [Listeners\RevertToCentralContext::class],
        ];
    }

    private function bootEvents(): void
    {
        foreach ($this->events() as $event => $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof JobPipeline) {
                    $listener = $listener->toListener();
                }

                Event::listen($event, $listener);
            }
        }
    }

    /**
     * Load routes/tenant.php with the package's "tenant" route-mode flag.
     */
    private function mapRoutes(): void
    {
        $this->app->booted(function (): void {
            Route::middleware('tenant')->group(base_path('routes/tenant.php'));
        });
    }

    /**
     * Make sure tenancy is initialised before any other route middleware
     * (e.g. route model binding), otherwise it would query the central database.
     */
    private function makeTenancyMiddlewareHighestPriority(): void
    {
        /** @var Kernel $kernel */
        $kernel = $this->app->make(HttpKernel::class);

        $tenancyMiddleware = [
            Middleware\PreventAccessFromUnwantedDomains::class,
            ...Config::array('tenancy.identification.middleware'),
        ];

        foreach (array_reverse($tenancyMiddleware) as $middleware) {
            $kernel->prependToMiddlewarePriority($middleware);
        }
    }
}
