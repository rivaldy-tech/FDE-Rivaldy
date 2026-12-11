<?php

declare(strict_types=1);

namespace App\Queries;

use App\Models\Author;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\CursorPaginator;

class AuthorSearch
{
    public function page(User $actor, array $filters): CursorPaginator
    {
        $authors = Author::query()->withCount(['books' => fn (Builder $books) => $books->visibleTo($actor)]);

        if (($keyword = $filters['q'] ?? null) !== null) {
            $authors->where(function (Builder $query) use ($keyword): void {
                CatalogSearch::contains($query, 'authors.name', $keyword);
                CatalogSearch::contains($query, 'authors.email', $keyword, 'or');
            });
        }

        if (isset($filters['role'])) {
            $authors->where('role', $filters['role']);
        }

        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? 'asc';
        $type = match ($sort) {
            'books_count' => 'int',
            'created_at' => 'date',
            default => 'text',
        };

        return Author::query()->withoutGlobalScopes()->fromSub($authors, 'authors')
            ->orderBy($sort, $direction)->orderBy('id', $direction)
            ->cursorPaginate(
                (int) ($filters['per_page'] ?? 20),
                cursor: CatalogSearch::cursor($filters['cursor'] ?? null, [$sort => $type, 'id' => 'int']),
            );
    }
}
