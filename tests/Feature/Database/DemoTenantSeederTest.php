<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Tests\TestCase;
use App\Models\Tenant;
use Database\Seeders\DemoTenantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DemoTenantSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        try {
            tenancy()->end();
            Tenant::with('domains')->get()->each(fn (Tenant $tenant) => $tenant->delete());
        } finally {
            parent::tearDown();
        }
    }

    public function test_it_creates_demo_tenants_with_their_own_domain_and_database(): void
    {
        $this->seed(DemoTenantSeeder::class);

        $tenant = Tenant::where('slug', 'acme-furniture')->firstOrFail();

        $this->assertSame(2, Tenant::count());
        $this->assertSame('acme-furniture.localhost', $tenant->domains()->value('domain'));
        $this->assertFileExists(database_path($tenant->database()->getName()));
    }

    public function test_running_it_twice_does_not_create_duplicates(): void
    {
        $this->seed(DemoTenantSeeder::class);
        $this->seed(DemoTenantSeeder::class);

        $this->assertSame(2, Tenant::count());
    }
}
