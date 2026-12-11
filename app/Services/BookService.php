<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiProblem;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BookService
{
    public function __construct(private readonly PublicImages $images)
    {
    }

    public function create(User $actor, array $data, ?UploadedFile $cover): Book
    {
        Gate::forUser($actor)->authorize('create', Book::class);

        return $this->images->write($cover, 'covers', function (?string $path) use ($actor, $data): Book {
            $book = new Book();
            $this->applyFields($actor, $book, $data, $path);
            $slots = $this->validateSlots($this->inputsToSlots($data));
            $book->save();
            $book->assignments()->createMany($slots);
            $this->record($book, $actor, 'created', ['fields' => $book->getAttributes(), 'authors' => $slots]);
            if ($book->status === Book::PUBLISHED) {
                $this->record($book, $actor, 'published', ['status' => Book::PUBLISHED]);
            }

            return $this->catalog($book->id);
        });
    }

    public function update(User $actor, Book $record, array $data, ?UploadedFile $cover): Book
    {
        return $this->images->write($cover, 'covers', function (?string $path) use ($actor, $record, $data): Book {
            $book = Book::query()->lockForUpdate()->findOrFail($record->id);
            Gate::forUser($actor)->authorize('update', $book);
            $book->loadMax('audits as latest_audit_id', 'id');

            if (($data['version'] ?? null) !== $book->version()) {
                throw new ApiProblem(409, 'BOOK_STALE', 'The book was changed by another operation.', ['version' => $book->version()]);
            }

            $oldStatus = $book->status;
            $oldCover = $book->cover_path;
            $beforeSlots = $this->currentSlots($book);
            $afterSlots = $this->validateSlots($this->inputsToSlots($data, $beforeSlots));
            $this->applyFields($actor, $book, $data, $path);
            $fields = $this->changes($book);

            if ($fields === [] && $beforeSlots === $afterSlots) {
                return $this->catalog($book->id);
            }

            $book->save();
            if ($beforeSlots !== $afterSlots) {
                $book->assignments()->delete();
                $book->assignments()->createMany($afterSlots);
                $fields['authors'] = ['before' => $beforeSlots, 'after' => $afterSlots];
            }

            $this->record($book, $actor, ! empty($data['overwrite']) ? 'overwritten' : 'updated', $fields);
            if ($oldStatus !== $book->status && $book->status === Book::PUBLISHED) {
                $this->record($book, $actor, 'published', ['status' => $fields['status']]);
            }

            if ($oldCover !== $book->cover_path) {
                $this->images->forgetAfterCommit($oldCover);
            }

            return $this->catalog($book->id);
        });
    }

    public function archive(User $actor, Book $record): void
    {
        DB::transaction(function () use ($actor, $record): void {
            $book = Book::query()->lockForUpdate()->findOrFail($record->id);
            Gate::forUser($actor)->authorize('delete', $book);
            $this->record($book, $actor, 'deleted', ['authors' => $this->currentSlots($book)]);
            $book->assignments()->delete();
            $book->delete();
        }, 3);
    }

    public function restore(User $actor, int $id, array $data): Book
    {
        Gate::forUser($actor)->authorize('viewArchived', Book::class);

        return DB::transaction(function () use ($actor, $id, $data): Book {
            $book = Book::onlyTrashed()->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('restore', $book);

            if ($book->isbn_normalized !== null && Book::query()->where('isbn_normalized', $book->isbn_normalized)->exists()) {
                throw new ApiProblem(409, 'ISBN_CONFLICT', 'An active book already uses this ISBN.');
            }

            if (! Publisher::query()->lockForUpdate()->find($book->publisher_id)) {
                throw new ApiProblem(409, 'PUBLISHER_UNAVAILABLE', 'The original publisher is unavailable.');
            }

            $audit = $book->audits()->where('event', 'deleted')->latest('id')->first();
            $snapshot = $audit?->changes['authors'] ?? $this->currentSlots($book);

            try {
                $slots = $this->validateSlots($this->inputsToSlots($data, $snapshot));
            } catch (ValidationException $exception) {
                throw new ApiProblem(409, 'RESTORE_AUTHOR_CONFLICT', 'Choose valid authors before restoring this book.', $exception->errors());
            }

            $book->restore();
            $book->assignments()->delete();
            $book->assignments()->createMany($slots);
            $this->record($book, $actor, 'restored', ['authors' => $slots]);

            return $this->catalog($book->id);
        }, 3);
    }

    private function applyFields(User $actor, Book $book, array $data, ?string $path): void
    {
        $original = $book->status;
        $book->fill(Arr::only($data, ['title', 'isbn', 'publisher_id', 'status', 'price', 'pages', 'publication_date', 'description']));

        if (($original !== $book->status || ! $book->exists) && $book->status === Book::PUBLISHED) {
            Gate::forUser($actor)->authorize('Publish:Book');
        }

        if ($book->status === Book::PUBLISHED && $book->isbn === null) {
            throw ValidationException::withMessages(['isbn' => 'An ISBN-13 is required for published books.']);
        }

        if ($book->isbn !== null && ! Book::validIsbn($book->isbn)) {
            throw ValidationException::withMessages(['isbn' => 'Enter a valid ISBN-13.']);
        }

        $book->isbn_normalized = $book->isbn === null ? null : Book::normalizeIsbn($book->isbn);

        if ($book->isbn_normalized !== null && Book::query()
            ->where('isbn_normalized', $book->isbn_normalized)
            ->when($book->exists, fn (Builder $query) => $query->whereKeyNot($book->id))->exists()) {
            throw ValidationException::withMessages(['isbn' => 'This ISBN is already used by an active book.']);
        }

        if (! Publisher::query()->lockForUpdate()->find($book->publisher_id)) {
            throw ValidationException::withMessages(['publisher_id' => 'Select an active publisher.']);
        }

        if ($path !== null || ! empty($data['remove_cover'])) {
            $book->cover_path = $path;
        }
    }

    private function inputsToSlots(array $data, array $existing = []): array
    {
        $primary = $data['primary_author_id'] ?? collect($existing)->firstWhere('role', Author::PRIMARY)['author_id'] ?? null;
        $coauthors = $data['co_author_ids'] ?? array_column(
            array_values(array_filter($existing, fn (array $slot) => $slot['role'] === Author::COAUTHOR)),
            'author_id',
        );

        $slots = [['author_id' => (int) $primary, 'role' => Author::PRIMARY, 'position' => 0]];
        foreach (array_values($coauthors) as $index => $id) {
            $slots[] = ['author_id' => (int) $id, 'role' => Author::COAUTHOR, 'position' => $index + 1];
        }

        return $slots;
    }

    private function validateSlots(array $slots): array
    {
        $ids = array_column($slots, 'author_id');

        if (count($ids) > 4 || count(array_unique($ids)) !== count($ids)) {
            throw ValidationException::withMessages(['co_author_ids' => 'Choose at most three distinct co-authors, different from the primary author.']);
        }

        $authors = Author::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($slots as $slot) {
            if ($authors->get($slot['author_id'])?->role !== $slot['role']) {
                $field = $slot['role'] === Author::PRIMARY ? 'primary_author_id' : 'co_author_ids';
                throw ValidationException::withMessages([$field => 'Choose an active author with the required role.']);
            }
        }

        return $slots;
    }

    private function currentSlots(Book $book): array
    {
        return $book->assignments()->orderBy('position')->get(['author_id', 'role', 'position'])
            ->map(fn ($slot) => ['author_id' => (int) $slot->author_id, 'role' => $slot->role, 'position' => $slot->position])->all();
    }

    private function changes(Book $book): array
    {
        $changes = [];
        foreach ($book->getDirty() as $key => $value) {
            $changes[$key] = ['before' => $book->getRawOriginal($key), 'after' => $value];
        }

        return $changes;
    }

    private function record(Book $book, User $actor, string $event, array $changes): void
    {
        $book->audits()->create(['user_id' => $actor->id, 'event' => $event, 'changes' => $changes]);
    }

    private function catalog(int $id): Book
    {
        return Book::query()->withCatalog()->findOrFail($id);
    }
}
