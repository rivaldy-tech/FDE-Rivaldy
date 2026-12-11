<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class CatalogPolicy
{
    protected const RESOURCE = '';

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->allows($user, 'View');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create');
    }

    public function update(User $user, Model $record): bool
    {
        return $this->allows($user, 'Update');
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->allows($user, 'Delete');
    }

    protected function allows(User $user, string $action): bool
    {
        return $user->is_active && $user->checkPermissionTo($action.':'.static::RESOURCE);
    }
}
