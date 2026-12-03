<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
| Accounts API v1 — served at /api/v1/accounts, route names api.v1.accounts.*
| Placeholder until the Accounts endpoints are built in the next lesson.
*/

Route::get('ping', fn (): array => ['module' => 'accounts'])->name('ping');
