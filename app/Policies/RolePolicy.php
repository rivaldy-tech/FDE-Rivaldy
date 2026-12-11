<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class RolePolicy extends CatalogPolicy
{
    protected const RESOURCE = 'Role';

    public function update(User $user, Model $record): bool
    {
        return ! $record->is_predefined && parent::update($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return ! $record->is_predefined && parent::delete($user, $record);
    }
}
