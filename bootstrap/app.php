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

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trusted proxies come from config/trustedproxy.php. Only the client address and scheme are read;
        // X-Forwarded-Host stays ignored so a visitor cannot choose the host used in links.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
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

// Hosts with a fixed document root: an untracked bootstrap/public-path.php returns that directory,
// so uploads and Vite assets resolve there for both web requests and Artisan.
if (is_file($publicPath = __DIR__.'/public-path.php')) {
    $app->usePublicPath(require $publicPath);
}

return $app;
