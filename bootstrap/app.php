<?php

use App\Enum\HttpResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append([
            \Illuminate\Http\Middleware\HandleCors::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->renderable(function (\Illuminate\Auth\AuthenticationException $e) {
            return ResponseBuilder::asError(HttpResponse::HTTP_UNAUTHORIZED)
                ->withHttpCode(HttpResponse::HTTP_UNAUTHORIZED)
                ->withMessage($e->getMessage())
                ->build();
        });

        $exceptions->renderable(function (RouteNotFoundException $e) {
            return ResponseBuilder::asError(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
                ->withHttpCode(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
                ->withMessage($e->getMessage())
                ->build();
        });

        $exceptions->renderable(function (\Illuminate\Validation\ValidationException $e) {


            return ResponseBuilder::asError(HttpResponse::HTTP_BAD_REQUEST)
                ->withHttpCode(HttpResponse::HTTP_BAD_REQUEST)
                ->withMessage($e->getMessage())
                ->withData($e->errors())
                ->build();
        });

        $exceptions->renderable(function (\Illuminate\Auth\Access\AuthorizationException $e) {

            return ResponseBuilder::asError(HttpResponse::HTTP_UNAUTHORIZED)
                ->withHttpCode(HttpResponse::HTTP_UNAUTHORIZED)
                ->withMessage($e->getMessage())
                ->build();
        });

        $exceptions->renderable(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e) {

            return ResponseBuilder::asError(HttpResponse::HTTP_NOT_FOUND)
                ->withHttpCode(HttpResponse::HTTP_NOT_FOUND)
                ->withMessage($e->getMessage())
                ->build();
        });

        $exceptions->renderable(function (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return ResponseBuilder::asError(HttpResponse::HTTP_EXPECTATION_FAILED)
                ->withHttpCode(HttpResponse::HTTP_EXPECTATION_FAILED)
                ->withMessage($e->getMessage())
                ->build();
        });
    })->create();
