<?php

declare(strict_types=1);

namespace App\Bootstrappers;

use Stancl\Tenancy\Contracts\Tenant;
use Illuminate\Support\Facades\Context;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;

/**
 * Adds the current tenant's key to Laravel's request context, so every log
 * entry (and every job dispatched) during a tenant request carries it.
 */
final class LogTenantContext implements TenancyBootstrapper
{
    public function bootstrap(Tenant $tenant): void
    {
        Context::add('tenant', $tenant->getTenantKey());
    }

    public function revert(): void
    {
        Context::forget('tenant');
    }
}
