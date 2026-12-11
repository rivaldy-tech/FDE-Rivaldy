<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiProblem;
use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::selectOne('select 1');
            Cache::get('health:probe');
        } catch (Throwable $exception) {
            Log::warning('health.dependencies_unavailable', ['type' => $exception::class]);
            throw new ApiProblem(503, 'UNAVAILABLE', 'The service is temporarily unavailable.');
        }

        return ApiResponse::data(['status' => 'ok']);
    }
}
