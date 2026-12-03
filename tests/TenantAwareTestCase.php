<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Tenant;
use Illuminate\Support\Str;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Base class for tests that work inside a tenant: it creates a tenant with a
 * domain, initialises tenancy, and cleans the tenant database up afterwards.
 */
abstract class TenantAwareTestCase extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected string $domain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Test Tenant '.Str::random(8)]);
        $this->domain = "{$this->tenant->slug}.localhost";
        $this->tenant->domains()->create(['domain' => $this->domain]);

        tenancy()->initialize($this->tenant);
    }

    protected function tearDown(): void
    {
        try {
            tenancy()->end();
            $this->tenant->delete();
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Full URL of a named route on the test tenant's domain.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected function tenantRoute(string $name, array $parameters = []): string
    {
        return "http://{$this->domain}".route($name, $parameters, absolute: false);
    }
}
