<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class AuthorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'bio' => $this->bio,
            'birth_date' => $this->birth_date?->toDateString(),
            'phone' => $this->phone,
            'website' => $this->website,
            'address' => $this->address,
            'nationality' => $this->nationality,
            'photo_url' => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null,
            'books_count' => $this->whenCounted('books'),
            'books_url' => route('authors.books', ['author' => $this->id], false),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
