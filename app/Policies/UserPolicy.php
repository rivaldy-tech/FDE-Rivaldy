<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends CatalogPolicy
{
    protected const RESOURCE = 'User';

    public function delete(User $user, Model $record): bool
    {
        return ! $user->is($record) && parent::delete($user, $record);
    }

    public function assignRoles(User $user, User $target): bool
    {
        return ! $user->is($target) && $this->allows($user, 'AssignRoles');
    }

    public function viewProfile(User $user, User $target): bool
    {
        return $user->is_active;
    }

    public function editProfile(User $user, User $target): bool
    {
        return $user->is_active && ($user->is($target)
            || ($user->checkPermissionTo('Moderate:Profile')
                && (! $target->hasRole('super_admin') || $user->hasRole('super_admin'))));
    }
}
