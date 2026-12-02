<?php

declare(strict_types=1);

use App\Models\Tenant;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromUnwantedDomains;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Loaded by TenancyServiceProvider with the "tenant" route-mode flag. These
| routes only answer on a tenant's domain, never on the central domain.
|
*/

Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromUnwantedDomains::class,
])->prefix('api/v1')->name('api.v1.')->group(function (): void {
    Route::get('tenant', function (): array {
        $tenant = Tenant::currentOrFail();

        return [
            'id' => $tenant->getTenantKey(),
            'name' => $tenant->name,
            'slug' => $tenant->slug,
        ];
    })->name('tenant');
});
