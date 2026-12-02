<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Tests\TestCase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Config;

class ApiVersioningTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
    }

    public function test_api_responds_with_json_even_when_the_client_does_not_ask_for_it(): void
    {
        $this->get('/api/v1')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson(['message' => 'hello world!']);
    }

    public function test_version_without_a_sunset_date_is_active(): void
    {
        $this->get('/api/v1')
            ->assertHeader('X-Api-Version', 'v1')
            ->assertHeader('X-Api-Version-Status', 'active')
            ->assertHeaderMissing('Sunset');
    }

    public function test_version_is_active_before_the_deprecation_notice_window(): void
    {
        Config::set('api.versions.v1', Date::today()->addDays(31)->toDateString());

        $this->get('/api/v1')
            ->assertHeader('X-Api-Version-Status', 'active')
            ->assertHeader('Sunset');
    }

    public function test_version_is_deprecated_inside_the_deprecation_notice_window(): void
    {
        $sunset = Date::today()->addDays(10);

        Config::set('api.versions.v1', $sunset->toDateString());

        $this->get('/api/v1')
            ->assertOk()
            ->assertHeader('X-Api-Version-Status', 'deprecated')
            ->assertHeader('Sunset', $sunset->endOfDay()->toRfc7231String());
    }

    public function test_version_past_its_sunset_date_is_gone(): void
    {
        Config::set('api.versions.v1', Date::yesterday()->toDateString());

        $this->get('/api/v1')
            ->assertGone()
            ->assertHeader('X-Api-Version-Status', 'sunset')
            ->assertJsonPath('message', 'API version v1 has been retired.');
    }

    public function test_unknown_api_route_returns_a_json_not_found(): void
    {
        $this->get('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message']);
    }
}
