<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use Tests\TestCase;
use App\Models\Tenant;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Context;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        // Leave the central context and remove tenant database files created by the test.
        // "finally" guarantees Laravel's own clean-up (rolling back the test transaction)
        // still runs even if our clean-up throws.
        try {
            tenancy()->end();
            Tenant::with('domains')->get()->each(fn (Tenant $tenant) => $tenant->delete());
        } finally {
            parent::tearDown();
        }
    }

    public function test_tenant_gets_a_uuid_and_a_slug_generated_from_its_name(): void
    {
        $tenant = Tenant::create(['name' => 'Acme Furniture']);

        $this->assertTrue(Str::isUuid((string) $tenant->getTenantKey()));
        $this->assertSame('acme-furniture', $tenant->slug);
    }

    public function test_creating_a_tenant_creates_and_migrates_its_own_database(): void
    {
        $tenant = Tenant::create(['name' => 'Acme Furniture']);

        $this->assertFileExists(database_path($tenant->database()->getName()));
        $this->assertTrue($tenant->run(fn () => Schema::hasTable('migrations')));
    }

    public function test_deleting_a_tenant_deletes_its_database(): void
    {
        $tenant = Tenant::create(['name' => 'Acme Furniture']);
        $databasePath = database_path($tenant->database()->getName());

        $tenant->delete();

        $this->assertFileDoesNotExist($databasePath);
    }

    public function test_deleting_a_tenant_with_several_domains_deletes_them_without_lazy_loading(): void
    {
        $tenant = Tenant::create(['name' => 'Acme Furniture']);
        $tenant->domains()->create(['domain' => 'acme-furniture.localhost']);
        $tenant->domains()->create(['domain' => 'acme.localhost']);

        // Fetch fresh, as a real request would; strict mode throws on any lazy load.
        Tenant::findOrFail($tenant->getTenantKey())->delete();

        $this->assertDatabaseCount('domains', 0);
    }

    public function test_tenant_is_identified_from_the_request_domain(): void
    {
        $tenant = Tenant::create(['name' => 'Acme Furniture']);
        $tenant->domains()->create(['domain' => 'acme-furniture.localhost']);

        $this->get('http://acme-furniture.localhost/api/v1/tenant')
            ->assertOk()
            ->assertHeader('X-Api-Version', 'v1')
            ->assertExactJson([
                'id' => $tenant->getTenantKey(),
                'name' => 'Acme Furniture',
                'slug' => 'acme-furniture',
            ]);
    }

    public function test_unknown_tenant_domain_returns_not_found(): void
    {
        $this->get('http://nobody.localhost/api/v1/tenant')
            ->assertNotFound()
            ->assertJsonPath('message', 'Tenant not found.');
    }

    public function test_tenant_routes_are_not_available_on_the_central_domain(): void
    {
        $this->get('http://localhost/api/v1/tenant')->assertNotFound();
    }

    public function test_tenant_key_is_added_to_the_log_context_only_while_tenancy_is_active(): void
    {
        $tenant = Tenant::create(['name' => 'Acme Furniture']);

        $this->assertSame($tenant->getTenantKey(), $tenant->run(fn () => Context::get('tenant')));
        $this->assertNull(Context::get('tenant'));
    }
}
