<?php

use App\Domain\Flights\Exceptions\ProviderException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            if ($exception instanceof ValidationException) {
                return response()->json([
                    'code' => 'validation_error',
                    'message' => 'The submitted search criteria are invalid.',
                    'details' => $exception->errors(),
                ], 422);
            }

            if ($exception instanceof ProviderException) {
                return response()->json([
                    'code' => 'provider_error',
                    'message' => 'Flight search is temporarily unavailable.',
                    'details' => [],
                ], 503);
            }

            if ($exception instanceof HttpExceptionInterface) {
                return response()->json([
                    'code' => 'http_error',
                    'message' => 'The requested API resource could not be handled.',
                    'details' => [],
                ], $exception->getStatusCode());
            }

            return response()->json([
                'code' => 'internal_error',
                'message' => 'An unexpected error occurred.',
                'details' => [],
            ], 500);
        });
    })->create();
