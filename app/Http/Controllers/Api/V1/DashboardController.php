<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\ApiResponse;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController
{
    public function __invoke(Request $request, DashboardService $dashboard): JsonResponse
    {
        Gate::authorize('View:Dashboard');

        return ApiResponse::data($dashboard->stats($request->user()));
    }
}
