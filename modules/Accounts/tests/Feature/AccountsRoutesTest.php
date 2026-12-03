<?php

declare(strict_types=1);

namespace Modules\Accounts\Tests\Feature;

use Tests\TenantAwareTestCase;

class AccountsRoutesTest extends TenantAwareTestCase
{
    public function test_module_routes_are_versioned_and_served_on_a_tenant_domain(): void
    {
        $this->get($this->tenantRoute('api.v1.accounts.ping'))
            ->assertOk()
            ->assertHeader('X-Api-Version', 'v1')
            ->assertExactJson(['module' => 'accounts']);
    }

    public function test_module_routes_are_not_served_on_the_central_domain(): void
    {
        $this->get('http://localhost/api/v1/accounts/ping')->assertNotFound();
    }
}
