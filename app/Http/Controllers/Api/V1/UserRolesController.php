<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\ApiResponse;
use App\Models\User;
use App\Services\UserRoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserRolesController
{
    public function __invoke(Request $request, User $user, UserRoleService $roles): JsonResponse
    {
        Gate::authorize('assignRoles', $user);
        $data = $request->validate([
            'roles' => ['required', 'array', 'list', 'min:1', 'max:4'],
            'roles.*' => ['required', 'string', 'max:32', 'distinct'],
        ]);
        $updated = $roles->replace($request->user(), $user, $data['roles']);

        return ApiResponse::data(['id' => $updated->id, 'roles' => $updated->getRoleNames()->values()->all()]);
    }
}
