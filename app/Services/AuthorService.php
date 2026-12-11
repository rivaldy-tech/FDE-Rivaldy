<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiProblem;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookAuthor;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AuthorService
{
    public function __construct(private readonly PublicImages $images)
    {
    }

    public function create(User $actor, array $data, ?UploadedFile $photo): array
    {
        Gate::forUser($actor)->authorize('create', Author::class);

        return $this->images->write($photo, 'authors', function (?string $path) use ($actor, $data): array {
            $this->validateEmail($data['email']);
            $duplicateName = Author::query()->whereRaw('lower(name) = lower(?)', [$data['name']])->exists();
            $author = Author::query()->create([...$data, 'photo_path' => $path]);
            $this->audit($actor, $author, 'created');

            return [$author, $duplicateName];
        });
    }

    public function update(User $actor, Author $record, array $data, ?UploadedFile $photo): Author
    {
        return $this->images->write($photo, 'authors', function (?string $path) use ($actor, $record, $data): Author {
            $author = Author::query()->lockForUpdate()->findOrFail($record->id);
            Gate::forUser($actor)->authorize('update', $author);
            $oldPhoto = $author->photo_path;
            $author->fill(Arr::except($data, ['acknowledge_impact', 'remove_photo', 'photo']));

            if ($author->isDirty('email')) {
                $this->validateEmail($author->email, $author);
            }

            $links = new Collection();
            if ($author->isDirty('role')) {
                $links = $this->activeLinks($author)->filter(fn (BookAuthor $link) => $link->role !== $author->role);
                if ($links->isNotEmpty() && empty($data['acknowledge_impact'])) {
                    throw new ApiProblem(409, 'ROLE_CHANGE_IMPACT', 'Acknowledge the affected book links before changing this role.', $this->impact($links));
                }

                $this->detach($actor, $links);
            }

            if ($path !== null || ! empty($data['remove_photo'])) {
                $author->photo_path = $path;
            }

            if ($author->isDirty()) {
                $changed = array_keys($author->getDirty());
                $author->save();
                $this->audit($actor, $author, 'updated', [
                    'fields' => array_values(array_diff($changed, ['email_normalized'])),
                    'detached' => $this->impact($links)['books'],
                ]);
            }

            if ($oldPhoto !== $author->photo_path) {
                $this->images->forgetAfterCommit($oldPhoto);
            }

            return $author;
        });
    }

    public function delete(User $actor, Author $record, bool $confirmed, bool $detachCoauthors): void
    {
        if (Gate::forUser($actor)->denies('delete', $record)) {
            $this->audit($actor, $record, 'delete_denied');
            Gate::forUser($actor)->authorize('delete', $record);
        }

        try {
            DB::transaction(function () use ($actor, $record, $confirmed, $detachCoauthors): void {
                $author = Author::query()->lockForUpdate()->findOrFail($record->id);
                $links = $this->activeLinks($author);
                $primary = $links->where('role', Author::PRIMARY);

                if ($primary->isNotEmpty()) {
                    throw new ApiProblem(409, 'PRIMARY_AUTHOR_IN_USE', 'Reassign the primary author on the affected books first.', $this->impact($primary));
                }

                if (! $confirmed) {
                    throw new ApiProblem(422, 'CONFIRMATION_REQUIRED', 'Explicit confirmation is required.', $this->impact($links));
                }

                if ($links->isNotEmpty() && ! $detachCoauthors) {
                    throw new ApiProblem(409, 'COAUTHOR_DETACH_REQUIRED', 'Confirm detaching the co-author links.', $this->impact($links));
                }

                $this->detach($actor, $links);
                $author->delete();
                $this->audit($actor, $author, 'deleted', [
                    'outcome' => $links->isEmpty() ? 'deleted' : 'cascade',
                    'detached' => $this->impact($links)['books'],
                ]);
            }, 3);
        } catch (ApiProblem $problem) {
            $this->audit($actor, $record, 'delete_blocked', [
                'reason' => $problem->errorCode,
                ...($problem->details ?? []),
            ]);
            throw $problem;
        }
    }

    private function validateEmail(string $email, ?Author $current = null): void
    {
        $active = Author::query()->where('email_normalized', User::normalizeEmail($email));

        if ($current !== null) {
            $active->whereKeyNot($current->id);
        }

        if ($active->exists()) {
            throw ValidationException::withMessages(['email' => 'This email is already used by an active author.']);
        }
    }

    private function activeLinks(Author $author): Collection
    {
        // Lock parent books before reading the slots again. An archive may have detached
        // them while waiting for the book lock.
        $books = Book::query()->whereIn('id', $author->assignments()->select('book_id'))
            ->orderBy('id')->lockForUpdate()->get(['id', 'title']);

        return $author->assignments()->whereIn('book_id', $books->modelKeys())->get()
            ->each(fn (BookAuthor $link) => $link->setRelation('book', $books->find($link->book_id)));
    }

    private function detach(User $actor, Collection $links): void
    {
        foreach ($links as $link) {
            $link->book->audits()->create([
                'event' => 'updated',
                'user_id' => $actor->id,
                'changes' => ['removed_author' => $link->only(['author_id', 'role', 'position'])],
            ]);
        }

        if ($links->isNotEmpty()) {
            BookAuthor::query()->whereKey($links->modelKeys())->delete();
            Book::query()->whereKey($links->pluck('book_id')->all())->update(['updated_at' => now()]);
        }
    }

    private function impact(Collection $links): array
    {
        return ['books' => $links->map(fn (BookAuthor $link) => [
            'id' => $link->book_id,
            'title' => $link->book->title,
            'role' => $link->role,
        ])->values()->all()];
    }

    private function audit(User $actor, Author $author, string $event, array $properties = []): void
    {
        activity('authors')->performedOn($author)->causedBy($actor)
            ->event($event)->withProperties($properties)->log($event);
    }
}
