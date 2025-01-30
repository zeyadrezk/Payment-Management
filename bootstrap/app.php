<?php

use App\Service\ApiResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::prefix('api/v1')
                ->middleware('api')
                ->name('api.v1.')
                ->group(base_path('routes/api/v1.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(fn (ValidationException $e) => ApiResponse::error(
            $e->getMessage(),
            Response::HTTP_UNPROCESSABLE_ENTITY,
            $e->errors()
        ));

        $exceptions->render(fn (\Illuminate\Database\Eloquent\ModelNotFoundException $e) => ApiResponse::error(
            'Resource not found',
            Response::HTTP_BAD_REQUEST
        ));

        $exceptions->render(fn (\Illuminate\Auth\AuthenticationException $e) => ApiResponse::error(
            'Unauthenticated.',
            Response::HTTP_UNAUTHORIZED
        ));

        $exceptions->render(fn (\Illuminate\Auth\Access\AuthorizationException $e) => ApiResponse::error(
            $e->getMessage() ?: 'Forbidden',
            Response::HTTP_FORBIDDEN
        ));

        $exceptions->render(fn (Exception $e) => ApiResponse::error(
            $e->getMessage(),
            Response::HTTP_INTERNAL_SERVER_ERROR
        ));
    })->create();
