<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardSnapshot;
use Filament\Widgets\ChartWidget;

class StatusChart extends ChartWidget
{
    protected ?string $heading = 'Distribusi status buku';
    public static function canView(): bool
    {
        return auth()->user()?->can('View:Dashboard') ?? false;
    }
    protected function getData(): array
    {
        $status = DashboardSnapshot::load()['status'] ?? [];
        return ['datasets' => [['label' => 'Buku','data' => array_column($status, 'count'),'backgroundColor' => ['#2563eb','#f59e0b','#64748b']]],'labels' => array_keys($status)];
    }
    public function getDescription(): ?string
    {
        return DashboardSnapshot::load() === null ? 'Data grafik tidak tersedia. Muat ulang halaman untuk mencoba lagi.' : null;
    }
    protected function getType(): string
    {
        return 'doughnut';
    }
}
