<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserAccountService
{
    public function create(User $actor, array $data): User
    {
        Gate::forUser($actor)->authorize('create', User::class);
        $data['email'] = User::normalizeEmail($data['email'] ?? '');
        $data = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email_normalized')],
            'password' => ['required', 'string', 'min:12', 'max:72'],
            'roles' => ['nullable', 'array', 'list', 'max:4'],
            'roles.*' => ['string', 'distinct'],
        ])->validate();
        return DB::transaction(function () use ($actor, $data): User {
            Gate::forUser($actor)->authorize('create', User::class);
            $user = User::query()->create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'is_active' => true]);
            app(UserRoleService::class)->replace($actor, $user, ! empty($data['roles']) ? $data['roles'] : ['viewer']);
            activity('users')->performedOn($user)->causedBy($actor)->event('created')->withProperties(['fields' => ['name', 'email', 'is_active']])->log('created');
            return $user;
        });
    }

    public function changeAccess(User $actor, User $target, bool $active, ?string $password): void
    {
        Gate::forUser($actor)->authorize('update', $target);
        if ($actor->is($target) && ! $active) {
            throw ValidationException::withMessages(['is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }
        Validator::make(['password' => $password], ['password' => ['nullable', 'string', 'min:12', 'max:72']])->validate();
        DB::transaction(function () use ($actor, $target, $active, $password): void {
            $user = User::query()->lockForUpdate()->findOrFail($target->id);
            Gate::forUser($actor)->authorize('update', $user);
            $user->is_active = $active;
            $fields = $user->isDirty('is_active') ? ['is_active'] : [];
            if (! $active && $user->isDirty('is_active')) {
                $user->remember_token = Str::random(60);
                $user->tokens()->delete();
            }
            if ($password !== null && $password !== '') {
                $user->password = $password;
                $user->remember_token = Str::random(60);
                $user->tokens()->delete();
                $fields[] = 'password';
            }
            $user->save();
            if ($fields !== []) {
                activity('users')->performedOn($user)->causedBy($actor)->event('access_updated')->withProperties(['fields' => $fields])->log('access_updated');
            }
        });
    }
}
