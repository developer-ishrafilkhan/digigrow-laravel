<?php

use App\Http\Middleware\EnsureAdmin;
use App\Support\ThrottledMySqlConnector;
use Illuminate\Database\QueryException;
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
        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);

        // Logout must always work, even from a page left open long enough for its form token to go stale.
        $middleware->validateCsrfTokens(except: ['logout']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Last resort when the database stays out of reach: a "please wait" page that retries by itself.
        $exceptions->render(function (QueryException $e, Request $request) {
            if (! ThrottledMySqlConnector::isConnectionRefusal($e)) {
                return null;
            }

            return $request->expectsJson()
                ? response()->json(['message' => 'Server busy'], 503)
                : response()->view('errors.busy', ['retry' => $request->isMethod('GET')], 503);
        });
    })->create();
