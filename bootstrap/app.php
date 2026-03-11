<?php

use App\Http\Middleware\TelemetryMiddleware;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [
            TelemetryMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                $request->attributes->set('error_category', 'VALIDATION_ERROR');

                return response()->json([
                    'status' => 'error',
                    'error_category' => 'VALIDATION_ERROR',
                    'message' => 'Validation failed',
                    'errors' => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (QueryException $e, Request $request) {
            if ($request->is('api/*')) {
                $request->attributes->set('error_category', 'DATABASE_ERROR');

                return response()->json([
                    'status' => 'error',
                    'error_category' => 'DATABASE_ERROR',
                    'message' => 'Database query failed',
                ], 500);
            }
        });

        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                $existingCategory = $request->attributes->get('error_category');

                if (!$existingCategory) {
                    $request->attributes->set('error_category', 'SYSTEM_ERROR');
                }

                return response()->json([
                    'status' => 'error',
                    'error_category' => $request->attributes->get('error_category', 'UNKNOWN'),
                    'message' => $e->getMessage() ?: 'System error',
                ], 500);
            }
        });
    })
    ->create();