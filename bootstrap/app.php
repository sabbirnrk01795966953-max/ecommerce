<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\VerifyOmsCatalogToken;
use App\Http\Middleware\OmsCatalogAudit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'oms.catalog' => VerifyOmsCatalogToken::class,
            'oms.audit' => OmsCatalogAudit::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
