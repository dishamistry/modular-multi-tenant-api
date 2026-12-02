# Multi Tenant Modular API

A sales API that many businesses can share. Each business (a **tenant**) gets its own database and its own subdomain, so one tenant can never see another's customers, products or orders.


## Tech stack

- PHP 8.5, Laravel 13
- [stancl/tenancy](https://tenancyforlaravel.com) v4 for multi-tenancy (one SQLite database per tenant)
- PHPUnit, Pint and Larastan (PHPStan level 8)

## How it works

```
localhost:8000                  → central app (knows about tenants and their domains)
acme-furniture.localhost:8000   → Acme Furniture's API, using Acme's own database
```

When a request comes in, the subdomain is matched to a tenant. Laravel then switches the database, cache and file storage to that tenant before any controller runs, so the code inside the app doesn't need to think about tenants.

## What's built so far

- **JSON-only API.** Every response is JSON, including errors and 404s.
- **API versioning.** URLs look like `/api/v1/...`. Every response has `X-Api-Version` and `X-Api-Version-Status` headers. Versions are listed in `config/api.php`. If you give a version a sunset date, it shows as `deprecated` 30 days before that date and returns `410 Gone` after it.
- **Multi-tenancy.** Creating a tenant creates and migrates its database automatically. Unknown subdomains return 404. Log entries include the tenant's ID.
- **Quality checks.** Pint for formatting and Larastan at level 8. There's also a custom PHPStan rule that blocks global helpers like `config()` and `request()` in app code, so dependencies stay visible.

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Create a tenant using `php artisan tinker`:

```php
$tenant = App\Models\Tenant::create(['name' => 'Acme Furniture']);
$tenant->domains()->create(['domain' => 'acme-furniture.localhost']);
```

Then open `http://acme-furniture.localhost:8000/api/v1/tenant`. Any `*.localhost` address points to your own machine, so you don't need to edit your hosts file.

## Useful commands

| Command | What it does |
|---|---|
| `php artisan test` | Run the tests |
| `composer format` | Fix code style |
| `composer quality` | Check style, then run static analysis |

## Endpoints

| Method | URL | Domain | Description |
|---|---|---|---|
| GET | `/api/v1` | central | Hello world / version check |
| GET | `/api/v1/tenant` | tenant | The current tenant |
