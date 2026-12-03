<?php

declare(strict_types=1);

namespace App\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Gives a model a public, unguessable identifier in a "ref" column.
 *
 * The integer "id" stays the primary key for fast joins inside the database,
 * while "ref" (a time-ordered UUIDv7) is the only identifier the API exposes
 * and the one used for route model binding, e.g. /accounts/{ref}.
 */
trait HasRef
{
    use HasUuids;

    /**
     * Only "ref" gets a generated UUID; "id" stays auto-incrementing.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['ref'];
    }

    public function getRouteKeyName(): string
    {
        return 'ref';
    }
}
