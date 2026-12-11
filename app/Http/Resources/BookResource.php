<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $primary = $this->authors->first(fn ($author) => $author->pivot->role === Author::PRIMARY);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'isbn' => $this->isbn,
            'isbn_normalized' => $this->isbn_normalized,
            'publisher_id' => $this->publisher_id,
            'publisher' => $this->publisher ? new PublisherResource($this->publisher) : null,
            'status' => $this->status,
            'price' => $this->price,
            'pages' => $this->pages,
            'publication_date' => $this->publication_date?->toDateString(),
            'description' => $this->description,
            'cover_url' => $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null,
            'primary_author' => $primary ? $this->author($primary) : null,
            'co_authors' => $this->authors->filter(fn ($author) => $author->pivot->role === Author::COAUTHOR)
                ->map(fn ($author) => $this->author($author))->values()->all(),
            'missing_primary_author' => $primary === null && ! $this->resource->trashed(),
            'version' => $this->resource->version(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),
        ];
    }

    private function author(Author $author): array
    {
        return [
            'id' => $author->id,
            'name' => $author->name,
            'role' => $author->pivot->role,
            'position' => $author->pivot->position,
        ];
    }
}
