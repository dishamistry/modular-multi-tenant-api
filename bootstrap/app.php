<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Foundation\Application;
use App\Http\Middleware\ApiVersioningMiddleware;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnforceJsonResponseMiddleware;
use Stancl\Tenancy\Contracts\TenantCouldNotBeIdentifiedException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToGroup('api', [
            EnforceJsonResponseMiddleware::class,
            ApiVersioningMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // An unknown tenant domain is a "not found", not a server error.
        $exceptions->map(
            TenantCouldNotBeIdentifiedException::class,
            fn (TenantCouldNotBeIdentifiedException $exception) => new NotFoundHttpException('Tenant not found.', $exception),
        );
    })->create();
