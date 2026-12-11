<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\ApiResponse;
use App\Http\Resources\ProfileResource;
use App\Models\User;
use App\Services\PublicImages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProfileController
{
    public function show(Request $request, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();
        Gate::authorize('viewProfile', $target);

        return ApiResponse::data((new ProfileResource($target))->resolve($request));
    }

    public function update(Request $request, PublicImages $images, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();
        Gate::authorize('editProfile', $target);

        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => User::normalizeEmail($email)]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email_normalized')->ignore($target->id)],
            'bio' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->save($request, $target, $images, $data);
    }

    public function uploadAvatar(Request $request, PublicImages $images, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();
        Gate::authorize('editProfile', $target);
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=150,min_height=150'],
        ]);

        return $this->save($request, $target, $images, [], avatar: $request->file('avatar'));
    }

    public function deleteAvatar(Request $request, PublicImages $images, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();
        Gate::authorize('editProfile', $target);

        return $this->save($request, $target, $images, [], removeAvatar: true);
    }

    private function save(Request $request, User $target, PublicImages $images, array $data, bool $removeAvatar = false, ?UploadedFile $avatar = null): JsonResponse
    {
        $actor = $request->user();
        $updated = $images->write($avatar, 'avatars', function (?string $path) use ($actor, $target, $images, $data, $removeAvatar): User {
            $profile = User::query()->lockForUpdate()->findOrFail($target->id);
            Gate::forUser($actor)->authorize('editProfile', $profile);
            $oldAvatar = $profile->avatar;
            $profile->fill($data);
            if ($profile->isDirty('email')) {
                $profile->email_verified_at = null;
            }

            if ($path !== null || $removeAvatar) {
                $profile->avatar = $path;
            }

            $fields = array_keys(Arr::except($profile->getDirty(), ['email_normalized']));
            $profile->save();

            if ($oldAvatar !== $profile->avatar) {
                $images->forgetAfterCommit($oldAvatar);
            }

            if (! $actor->is($profile) && $fields !== []) {
                $event = $removeAvatar ? 'avatar_removed' : 'profile_moderated';
                activity('profiles')->performedOn($profile)->causedBy($actor)
                    ->event($event)->withProperties(['fields' => $fields])->log($event);
            }

            return $profile;
        });

        return ApiResponse::data((new ProfileResource($updated))->resolve($request));
    }
}
