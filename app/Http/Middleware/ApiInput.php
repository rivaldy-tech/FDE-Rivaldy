<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\ApiProblem;
use Closure;
use Illuminate\Http\Request;
use JsonException;
use Symfony\Component\HttpFoundation\Response;

class ApiInput
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api', 'api/*')) {
            return $next($request);
        }

        $request->headers->set('Accept', 'application/json');

        if (app()->environment('production') && (! config('app.key') || config('app.debug') || ! config('session.secure'))) {
            throw new ApiProblem(503, 'UNAVAILABLE', 'The service is temporarily unavailable.');
        }

        if ((int) $request->header('Content-Length', 0) > 6 * 1024 * 1024
            || strlen($request->getContent()) > 6 * 1024 * 1024) {
            throw new ApiProblem(413, 'PAYLOAD_TOO_LARGE', 'The request body is too large.');
        }

        if ($request->isJson() && $request->getContent() !== '') {
            try {
                $payload = json_decode($request->getContent(), false, 32, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw new ApiProblem(400, 'INVALID_JSON', 'The request body contains invalid JSON.');
            }

            if (! is_object($payload)) {
                throw new ApiProblem(400, 'INVALID_JSON', 'The JSON body must be an object.');
            }
        }

        return $next($request);
    }
}
