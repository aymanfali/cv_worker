<?php

use App\Http\Middleware\ApiSetLocale;
use App\Http\Middleware\EnsureDashboardAccess;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Support\Api\ApiErrorCode;
use App\Support\Api\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['dashboard.access' => EnsureDashboardAccess::class]);
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->redirectGuestsTo(function (Request $request) {
            return route('login', [
                'locale' => $request->route('locale') ?? config('app.locale'),
            ]);
        });

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SetLocale::class,
        ]);

        $middleware->api(append: [
            ApiSetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $e, Request $request) {
            return $request->is('api/*') ? ApiResponse::error('The given data was invalid.', ApiErrorCode::VALIDATION_ERROR, 422, $e->errors()) : null;
        });
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return $request->is('api/*') ? ApiResponse::error('Unauthenticated.', ApiErrorCode::UNAUTHENTICATED, 401) : null;
        });
        $exceptions->render(function (AuthorizationException $e, Request $request) {
            return $request->is('api/*') ? ApiResponse::error('You are not authorized to perform this action.', ApiErrorCode::FORBIDDEN, 403) : null;
        });
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            return $request->is('api/*') ? ApiResponse::error('The HTTP method is not allowed for this endpoint.', ApiErrorCode::METHOD_NOT_ALLOWED, 405) : null;
        });
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            return $request->is('api/*') ? ApiResponse::error('Resource not found.', ApiErrorCode::NOT_FOUND, 404) : null;
        });
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            return $request->is('api/*') ? ApiResponse::error($e->getStatusCode() === 429 ? 'Too many requests.' : 'Request failed.', $e->getStatusCode() === 429 ? ApiErrorCode::RATE_LIMITED : 'HTTP_ERROR', $e->getStatusCode()) : null;
        });
        $exceptions->render(function (Throwable $e, Request $request) {
            return $request->is('api/*') ? ApiResponse::error('Internal server error.', ApiErrorCode::SERVER_ERROR, 500) : null;
        });
    })->create();
