<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProfileService
{
    public function save(User $actor, User $target, array $data, ?UploadedFile $avatar = null, bool $removeAvatar = false): User
    {
        Gate::forUser($actor)->authorize('editProfile', $target);
        if (isset($data['email'])) {
            $data['email'] = User::normalizeEmail($data['email']);
        }
        $validated = Validator::make([...$data, 'avatar' => $avatar, 'remove_avatar' => $removeAvatar], [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email:rfc', 'max:255', Rule::unique('users', 'email_normalized')->ignore($target->id)],
            'bio' => ['sometimes', 'nullable', 'string', 'max:500'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=150,min_height=150', 'prohibited_if:remove_avatar,true,1'],
            'remove_avatar' => ['boolean'],
        ])->validate();
        return app(PublicImages::class)->write($avatar, 'avatars', function (?string $path) use ($actor, $target, $validated, $removeAvatar): User {
            $profile = User::query()->lockForUpdate()->findOrFail($target->id);
            Gate::forUser($actor)->authorize('editProfile', $profile);
            $oldAvatar = $profile->avatar;
            $profile->fill(Arr::only($validated, ['name', 'email', 'bio']));
            if ($profile->isDirty('email')) {
                $profile->email_verified_at = null;
            }
            if ($path !== null || $removeAvatar) {
                $profile->avatar = $path;
            }
            $fields = array_keys(Arr::except($profile->getDirty(), ['email_normalized']));
            $profile->save();
            if ($oldAvatar !== $profile->avatar) {
                app(PublicImages::class)->forgetAfterCommit($oldAvatar);
            }
            if (! $actor->is($profile) && $fields !== []) {
                $event = $removeAvatar ? 'avatar_removed' : 'profile_moderated';
                activity('profiles')->performedOn($profile)->causedBy($actor)->event($event)->withProperties(['fields' => $fields])->log($event);
            }
            return $profile;
        });
    }
}
