<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeds the central database.
 *
 * Note: this seeder must NOT use the WithoutModelEvents trait. Creating a
 * tenant relies on model events: one generates the tenant's UUID, and
 * TenantCreated triggers creating and migrating the tenant's database.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DemoTenantSeeder::class,
        ]);
    }
}
