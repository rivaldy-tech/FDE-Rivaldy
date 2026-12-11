<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $private = $request->user()?->is($this->resource) || $request->user()?->can('editProfile', $this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->when($private, $this->email),
            'bio' => $this->bio,
            'roles' => $this->getRoleNames()->values()->all(),
            'avatar_url' => $this->avatar ? Storage::disk('public')->url($this->avatar) : null,
            'last_login_at' => $this->when($private, $this->last_login_at?->toISOString()),
        ];
    }
}
