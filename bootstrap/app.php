<?php

use App\Http\Middleware\CheckRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => CheckRole::class,
            'hrd.api' => \App\Http\Middleware\VerifyHrdApiToken::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\DetectMobileUi::class,
            \App\Http\Middleware\EnsureEmployeeAccountActive::class,
            \App\Http\Middleware\EnsureEmployeeEvaluationAcknowledged::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'api/v1/hrd/*',
            'api/spmb-webhook',
        ]);

        $middleware->encryptCookies(except: [
            'download_token',
            'sans_ui_mode',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, \Throwable $e) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
