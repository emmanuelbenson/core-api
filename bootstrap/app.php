<?php

use Alta\Shared\Presentation\Http\ApiExceptions;
use Alta\Shared\Presentation\Http\Middleware\AssignCorrelationId;
use Alta\Shared\Presentation\Http\Middleware\BindAudience;
use Alta\Shared\Presentation\Http\Middleware\BrowserGuard;
use Alta\Shared\Presentation\Http\Middleware\EnforceIdempotency;
use Alta\Shared\Presentation\Http\Middleware\SecurityHeaders;
use Alta\Shared\Presentation\Http\Middleware\ForceJsonResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: '',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [AssignCorrelationId::class, SecurityHeaders::class, ForceJsonResponse::class]);
        $middleware->alias([
            'audience' => BindAudience::class,
            'browser.guard' => BrowserGuard::class,
            'idempotent' => EnforceIdempotency::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        ApiExceptions::register($exceptions);
    })
    ->create();
