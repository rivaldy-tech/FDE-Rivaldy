<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardSnapshot;
use Filament\Widgets\Widget;

class RecentActivity extends Widget
{
    protected string $view = 'filament.widgets.recent-activity';
    public static function canView(): bool
    {
        return auth()->user()?->can('View:Dashboard') ?? false;
    }
    public function getActivity(): ?array
    {
        return DashboardSnapshot::load()['recent_activity'] ?? null;
    }
}
