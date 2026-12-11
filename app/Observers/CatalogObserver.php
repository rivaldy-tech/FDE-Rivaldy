<?php

declare(strict_types=1);

namespace App\Observers;

use App\Services\DashboardService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class CatalogObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private readonly DashboardService $dashboard)
    {
    }

    public function saved(): void
    {
        $this->dashboard->invalidate();
    }

    public function deleted(): void
    {
        $this->dashboard->invalidate();
    }
}
