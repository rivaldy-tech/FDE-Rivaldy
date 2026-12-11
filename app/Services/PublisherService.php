<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiProblem;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PublisherService
{
    public function save(User $actor, ?Publisher $record, array $data): Publisher
    {
        return DB::transaction(function () use ($actor, $record, $data): Publisher {
            $publisher = $record ? Publisher::query()->lockForUpdate()->findOrFail($record->id) : new Publisher();
            Gate::forUser($actor)->authorize($record ? 'update' : 'create', $record ? $publisher : Publisher::class);
            $publisher->fill($data);

            if ($publisher->isDirty('name')) {
                $matches = Publisher::query()->where('name_normalized', Publisher::normalizeName($publisher->name));
                if ($publisher->exists) {
                    $matches->whereKeyNot($publisher->id);
                }
                if ($matches->exists()) {
                    throw ValidationException::withMessages(['name' => 'This name is already used by an active publisher.']);
                }
            }

            $publisher->save();

            return $publisher;
        }, 3);
    }

    public function delete(User $actor, Publisher $record): void
    {
        DB::transaction(function () use ($actor, $record): void {
            $publisher = Publisher::query()->lockForUpdate()->findOrFail($record->id);
            Gate::forUser($actor)->authorize('delete', $publisher);

            if ($publisher->books()->withTrashed()->exists()) {
                throw new ApiProblem(409, 'PUBLISHER_IN_USE', 'This publisher is linked to one or more books.');
            }

            $publisher->delete();
        }, 3);
    }
}
