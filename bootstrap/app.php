<?php

declare(strict_types=1);

use App\Exceptions\ApiProblem;
use App\Http\ApiResponse;
use App\Http\Middleware\ApiInput;
use App\Http\Middleware\RequestContext;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend([RequestContext::class, ApiInput::class]);
        $middleware->statefulApi();
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api', 'api/*') ? null : '/admin/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e) => $request->is('api', 'api/*') || $request->expectsJson());
        $exceptions->dontReport([ApiProblem::class]);

        $exceptions->report(function (Throwable $exception): ?bool {
            if (! app()->bound('request') || ! request()->is('api/*', 'up')) {
                return null;
            }

            Log::error('api.exception', ['type' => $exception::class, 'code' => $exception->getCode()]);

            return false;
        });

        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api', 'api/*')) {
                return null;
            }

            if ($exception instanceof ApiProblem) {
                return ApiResponse::error($exception->status, $exception->errorCode, $exception->getMessage(), $exception->details);
            }

            if ($exception instanceof ValidationException) {
                return ApiResponse::error(422, 'VALIDATION_ERROR', 'The given data was invalid.', $exception->errors());
            }

            if ($exception instanceof AuthenticationException) {
                return ApiResponse::error(401, 'UNAUTHENTICATED', 'Authentication is required.');
            }

            if ($exception instanceof QueryException) {
                if (in_array((string) $exception->getCode(), ['23505', '23503', '40001', '40P01'], true)) {
                    return ApiResponse::error(409, 'DATA_CONFLICT', 'The data changed or conflicts with an existing record.');
                }
            }

            $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
            if ($status === 403) {
                Log::notice('auth.access_denied', [
                    'actor_id' => $request->user()?->getAuthIdentifier(),
                    'route' => $request->route()?->getName(),
                    'method' => $request->method(),
                ]);
            }

            [$code, $message] = match ($status) {
                400 => ['BAD_REQUEST', 'The request is invalid.'],
                401 => ['UNAUTHENTICATED', 'Authentication is required.'],
                403 => ['FORBIDDEN', 'You do not have permission for this action.'],
                404 => ['NOT_FOUND', 'The requested resource was not found.'],
                405 => ['METHOD_NOT_ALLOWED', 'This method is not supported.'],
                413 => ['PAYLOAD_TOO_LARGE', 'The request body is too large.'],
                419 => ['CSRF_MISMATCH', 'The session expired or the CSRF token is invalid.'],
                429 => ['RATE_LIMITED', 'Too many requests. Try again later.'],
                503 => ['UNAVAILABLE', 'The service is temporarily unavailable.'],
                default => $status < 500
                    ? ['REQUEST_FAILED', 'The request could not be processed.']
                    : ['SERVER_ERROR', 'An unexpected error occurred.'],
            };

            $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

            return ApiResponse::error($status, $code, $message, headers: $headers);
        });
    })
    ->create();
