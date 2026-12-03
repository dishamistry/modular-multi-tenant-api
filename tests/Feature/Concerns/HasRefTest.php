<?php

declare(strict_types=1);

namespace Tests\Feature\Concerns;

use Tests\TestCase;
use App\Concerns\HasRef;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class HasRefTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('widgets', function (Blueprint $table): void {
            $table->id();
            $table->uuid('ref')->unique();
            $table->timestamps();
        });
    }

    public function test_ref_is_generated_while_id_stays_auto_incrementing(): void
    {
        $widget = $this->newWidget();
        $widget->save();

        $this->assertTrue(Str::isUuid($widget->getAttribute('ref')));
        $this->assertSame(1, $widget->getKey());
    }

    public function test_an_existing_ref_is_not_overwritten(): void
    {
        $ref = (string) Str::uuid7();

        $widget = $this->newWidget();
        $widget->setAttribute('ref', $ref);
        $widget->save();

        $this->assertSame($ref, $widget->getAttribute('ref'));
    }

    public function test_route_model_binding_uses_the_ref(): void
    {
        $widget = $this->newWidget();
        $widget->save();

        $found = $this->newWidget()->resolveRouteBinding($widget->getAttribute('ref'));

        $this->assertSame('ref', $widget->getRouteKeyName());
        $this->assertTrue($widget->is($found));
    }

    public function test_route_model_binding_rejects_a_value_that_is_not_a_uuid(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->newWidget()->resolveRouteBinding('1');
    }

    private function newWidget(): Model
    {
        return new class extends Model
        {
            use HasRef;

            protected $table = 'widgets';
        };
    }
}
