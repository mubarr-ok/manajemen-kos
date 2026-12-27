<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withCommands()
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SetLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $exception): ?Response {
            if (app()->bound('view')) {
                return null;
            }

            // A bootstrap failure cannot be rendered through Blade or response().
            error_log(sprintf(
                '[KosKita bootstrap] %s at %s:%d',
                $exception::class,
                basename($exception->getFile()),
                $exception->getLine(),
            ));

            return new Response('KosKita gagal dimuat.', 500, ['Content-Type' => 'text/plain; charset=UTF-8']);
        });
    })
    ->create();
