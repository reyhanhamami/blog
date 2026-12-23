<?php

use App\Http\Middleware\ApplyTemplatePreview;
use App\Http\Middleware\LogArticleSaveFailures;
use App\Http\Middleware\LogLivewireTransportFailures;
use App\Http\Middleware\PrivateRobots;
use App\Http\Middleware\PublicVisitReceipt;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [PublicVisitReceipt::class, ApplyTemplatePreview::class]);
        $middleware->append(LogLivewireTransportFailures::class);
        $middleware->append(LogArticleSaveFailures::class);
        $middleware->append(PrivateRobots::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Livewire sends Accept: */*. Return JSON failures instead of login redirects.
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $exception) => ($request->hasHeader('X-Livewire') && $request->routeIs('*livewire.update'))
            || $request->expectsJson()
        );
    })->create();
