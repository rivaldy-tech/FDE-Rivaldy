<?php

declare(strict_types=1);

namespace App\Queries;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\CursorPaginator;

class BookSearch
{
    public function page(User $actor, array $filters, bool $archived = false): CursorPaginator
    {
        $query = Book::query()->withCatalog();
        $query = $archived ? $query->onlyTrashed() : $query->visibleTo($actor);

        if (($keyword = $filters['q'] ?? null) !== null) {
            $query->where(function (Builder $books) use ($keyword): void {
                CatalogSearch::contains($books, 'books.title', $keyword);
                CatalogSearch::contains($books, 'books.isbn', $keyword, 'or');
                $isbn = Book::normalizeIsbn($keyword);
                if ($isbn !== '' && ctype_digit($isbn)) {
                    CatalogSearch::contains($books, 'books.isbn_normalized', $isbn, 'or');
                }
                $books->orWhereHas('publisher', fn (Builder $publishers) => CatalogSearch::contains($publishers, 'publishers.name', $keyword));
                $books->orWhereHas('authors', fn (Builder $authors) => CatalogSearch::contains($authors, 'authors.name', $keyword));
            });
        }

        if (! empty($filters['publisher_ids'])) {
            $query->whereIn('publisher_id', $filters['publisher_ids']);
        }

        foreach (['status' => '=', 'min_price' => '>=', 'max_price' => '<='] as $field => $operator) {
            if (isset($filters[$field])) {
                $query->where($field === 'status' ? 'status' : 'price', $operator, $filters[$field]);
            }
        }

        BookAuthorCriteria::apply($query, $filters['authors'] ?? []);

        $sort = $archived ? 'deleted_at' : 'title';

        return $query->orderBy($sort, $archived ? 'desc' : 'asc')->orderBy('id')
            ->cursorPaginate(
                (int) ($filters['per_page'] ?? 15),
                cursor: CatalogSearch::cursor($filters['cursor'] ?? null, [$sort => $archived ? 'date' : 'text', 'id' => 'int']),
            );
    }
}
