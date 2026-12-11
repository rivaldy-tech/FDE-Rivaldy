<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UserRoleService
{
    public function replace(User $actor, User $target, array $names): User
    {
        Gate::forUser($actor)->authorize('assignRoles', $target);

        return DB::transaction(function () use ($actor, $target, $names): User {
            $roles = Role::query()->where('guard_name', 'web')->where('is_predefined', true)
                ->orderBy('id')->lockForUpdate()->get()->keyBy('name');
            $actor = User::query()->findOrFail($actor->id);
            $target = User::query()->lockForUpdate()->findOrFail($target->id);
            Gate::forUser($actor)->authorize('assignRoles', $target);

            $selected = $roles->toBase()->only($names);
            if (count($names) === 0 || $selected->count() !== count($names)) {
                throw ValidationException::withMessages(['roles' => 'Choose one or more distinct predefined roles.']);
            }

            $before = $target->getRoleNames()->sort()->values()->all();
            sort($names);

            if ($before !== $names) {
                $target->syncRoles($names);
                activity('roles')->performedOn($target)->causedBy($actor)
                    ->event('roles_changed')->withProperties(['before' => $before, 'after' => $names])->log('roles_changed');
            }

            return $target;
        }, 3);
    }
}
