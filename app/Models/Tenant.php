<?php

declare(strict_types=1);

namespace App\Models;

use Stancl\Tenancy\Tenancy;
use Illuminate\Support\Str;
use Stancl\Tenancy\Database\Models\Domain;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Database\Contracts\TenantWithDatabase;

/**
 * A business using the platform. Each tenant has its own database and
 * is reached through one or more domains, e.g. "acme-furniture.localhost".
 *
 * @property string $name
 * @property string $slug
 */
final class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase;
    use HasDomains;

    /**
     * Columns stored as real database columns. Anything else set on the
     * model is stored in the JSON "data" column by the package.
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'slug',
        ];
    }

    /**
     * @return HasMany<Domain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class, Tenancy::tenantKeyColumn())->chaperone('tenant');
    }

    protected static function booted(): void
    {
        self::creating(function (self $tenant): void {
            $tenant->slug = $tenant->slug ?: Str::slug($tenant->name);
        });
    }
}
