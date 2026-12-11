<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Support\DashboardSnapshot;
use App\Models\Book;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Throwable;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    public string $search = '';

    public function getHeading(): string
    {
        return 'Dashboard';
    }

    public function getSubheading(): ?string
    {
        return 'Ringkasan katalog dan aktivitas terbaru Anda.';
    }

    public function catalogData(): array
    {
        $user = auth()->user();
        $stats = $user->can('View:Dashboard') ? DashboardSnapshot::load() : null;
        $books = null;
        $error = false;

        if (Gate::allows('viewAny', Book::class)) {
            try {
                $search = mb_strtolower(trim(mb_substr($this->search, 0, 100)));
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
                $books = Book::query()->visibleTo($user)->with(['authors', 'publisher'])
                    ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                        ->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(isbn) LIKE ? ESCAPE '!'", [$pattern])))
                    ->latest('created_at')->orderByDesc('id')->limit(10)->get();
            } catch (Throwable $exception) {
                Log::warning('ui.dashboard_books_unavailable', ['exception' => get_class($exception)]);
                $error = true;
            }
        }

        return compact('stats', 'books', 'error');
    }
}
