<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\DashboardService;
use Illuminate\Support\Facades\Log;
use Throwable;

class DashboardSnapshot
{
    public static function load(): ?array
    {
        try {
            return app(DashboardService::class)->stats(auth()->user());
        } catch (Throwable $exception) {
            Log::warning('ui.dashboard_unavailable', ['exception' => get_class($exception)]);
            return null;
        }
    }
}
