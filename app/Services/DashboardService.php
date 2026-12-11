<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class DashboardService
{
    private const GENERATION = 'catalog:dashboard:generation';

    public function stats(User $viewer): array
    {
        $generation = Cache::get(self::GENERATION, 'initial');
        $visibility = $viewer->can('ViewDraft:Book') ? 'full' : 'published';

        return Cache::remember(
            'catalog:dashboard:'.$generation.':'.$visibility,
            config('bmp.dashboard_cache_seconds'),
            fn () => $this->compute($viewer),
        );
    }

    public function invalidate(): void
    {
        try {
            Cache::forever(self::GENERATION, (string) Str::uuid());
        } catch (Throwable) {
            Log::warning('catalog.dashboard_cache_invalidation_failed');
        }
    }

    private function compute(User $viewer): array
    {
        $books = Book::query()->visibleTo($viewer);
        $counts = (clone $books)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $status = ['published' => (int) $counts->get(Book::PUBLISHED, 0)];
        $activeBooks = array_sum($status);

        if ($viewer->can('ViewDraft:Book')) {
            $status['draft'] = (int) $counts->get(Book::DRAFT, 0);
            $activeBooks += $status['draft'];
            $status['archived'] = Book::onlyTrashed()->count();
        }

        $total = array_sum($status);
        $breakdown = collect($status)->map(fn (int $count) => [
            'count' => $count,
            'percentage' => $total > 0 ? round($count * 100 / $total, 2) : 0,
        ]);
        $recentBooks = $books->latest('updated_at')->orderByDesc('id')->limit(10)->get(['id', 'title', 'created_at', 'updated_at']);
        $recentAuthors = Author::query()->latest('updated_at')->orderByDesc('id')->limit(10)
            ->get(['id', 'name', 'created_at', 'updated_at']);

        return [
            'counts' => [
                'books' => $activeBooks,
                'authors' => Author::query()->count(),
                'publishers' => Publisher::query()->count(),
            ],
            'status' => $breakdown->all(),
            'recent_activity' => $recentBooks->toBase()->merge($recentAuthors)
                ->sortByDesc('updated_at')->take(10)->values()
                ->map(fn (Model $record) => [
                    'type' => $record instanceof Book ? 'book' : 'author',
                    'id' => $record->id,
                    'name' => $record instanceof Book ? $record->title : $record->name,
                    'event' => $record->updated_at->equalTo($record->created_at) ? 'created' : 'updated',
                    'at' => $record->updated_at->toISOString(),
                ])->all(),
        ];
    }
}
