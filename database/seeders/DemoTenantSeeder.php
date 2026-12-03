<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;

/**
 * Creates demo tenants for local development, each reachable at
 * {slug}.{central domain}, e.g. http://acme-furniture.localhost:8000.
 *
 * Safe to run more than once: existing tenants and domains are reused.
 */
final class DemoTenantSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const array TENANTS = [
        'Acme Furniture',
        'Globex Software',
    ];

    public function run(): void
    {
        $centralDomain = Config::array('tenancy.identification.central_domains')[0];

        foreach (self::TENANTS as $name) {
            $tenant = Tenant::firstOrCreate(['name' => $name]);

            $domain = $tenant->domains()->firstOrCreate([
                'domain' => "{$tenant->slug}.{$centralDomain}",
            ]);

            $this->command?->info("Tenant [{$name}] → http://{$domain->domain}");
        }
    }
}
