<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardSnapshot;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CatalogStats extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return auth()->user()?->can('View:Dashboard') ?? false;
    }
    protected function getStats(): array
    {
        $data = DashboardSnapshot::load();
        if ($data === null) {
            return [Stat::make('Statistik tidak tersedia', '—')->description('Muat ulang halaman untuk mencoba lagi.')];
        }
        $stats = [Stat::make('Buku aktif', $data['counts']['books']),Stat::make('Penulis', $data['counts']['authors']),Stat::make('Penerbit', $data['counts']['publishers'])];
        foreach ($data['status'] as $status => $value) {
            $stats[] = Stat::make(ucfirst($status), $value['count'])->description($value['percentage'].'%');
        }
        return $stats;
    }
}
