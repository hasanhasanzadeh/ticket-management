<?php

use Illuminate\Http\Request;
use App\Support\Http\ApiResponse;
use App\Exceptions\BusinessException;
use Illuminate\Foundation\Application;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        /*
        |--------------------------------------------------------------------------
        | JSON Response Detection
        |--------------------------------------------------------------------------
        */

        $exceptions->shouldRenderJsonWhen(
            fn(Request $request, Throwable $exception): bool => $request->is('api/*') || $request->expectsJson()
        );


        /*
        |--------------------------------------------------------------------------
        | Validation Exception - 422
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            ValidationException $exception,
            Request             $request
        ) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                message: 'Validation failed.',
                errors: $exception->errors(),
                status: 422
            );
        });


        /*
        |--------------------------------------------------------------------------
        | Authentication Exception - 401
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            AuthenticationException $exception,
            Request                 $request
        ) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                message: 'Unauthenticated.',
                status: 401
            );
        });


        /*
        |--------------------------------------------------------------------------
        | Authorization Exception - 403
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            AuthorizationException $exception,
            Request                $request
        ) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                message: 'You are not authorized to perform this action.',
                status: 403
            );
        });


        /*
        |--------------------------------------------------------------------------
        | Model Not Found Exception - 404
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            ModelNotFoundException $exception,
            Request                $request
        ) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                message: 'Resource not found.',
                status: 404
            );
        });


        /*
        |--------------------------------------------------------------------------
        | Business Exception
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            BusinessException $exception,
            Request           $request
        ) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                message: $exception->getMessage(),
                errors: $exception->errors ?: null,
                status: $exception->statusCode
            );
        });


        /*
        |--------------------------------------------------------------------------
        | HTTP Exceptions - 404, 405, 429, 503, ...
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            HttpExceptionInterface $exception,
            Request                $request
        ) {
            if (!$request->is('api/*')) {
                return null;
            }

            $status = $exception->getStatusCode();

            return ApiResponse::error(
                message: match ($status) {
                    404 => 'Resource not found.',
                    405 => 'Method not allowed.',
                    419 => 'Page expired.',
                    429 => 'Too many requests.',
                    503 => 'Service temporarily unavailable.',
                    default => 'HTTP request failed.',
                },
                status: $status
            );
        });


        /*
        |--------------------------------------------------------------------------
        | Internal Server Error - 500
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            Throwable $exception,
            Request   $request
        ) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                message: 'Internal server error.',
                status: 500
            );
        });

    })->create();
