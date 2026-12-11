<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\ApiResponse;
use App\Http\Requests\BookFilterRequest;
use App\Http\Requests\BookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Queries\BookSearch;
use App\Services\BookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BookController
{
    public function index(BookFilterRequest $request, BookSearch $search): JsonResponse
    {
        Gate::authorize('viewAny', Book::class);

        return ApiResponse::page($search->page($request->user(), $request->validated()), BookResource::class);
    }

    public function archived(BookFilterRequest $request, BookSearch $search): JsonResponse
    {
        Gate::authorize('viewArchived', Book::class);

        return ApiResponse::page($search->page($request->user(), $request->validated(), archived: true), BookResource::class);
    }

    public function show(Request $request, Book $book): JsonResponse
    {
        $record = Book::query()->visibleTo($request->user())->withCatalog()->findOrFail($book->id);
        Gate::authorize('view', $record);

        return ApiResponse::data((new BookResource($record))->resolve());
    }

    public function store(BookRequest $request, BookService $books): JsonResponse
    {
        Gate::authorize('create', Book::class);
        $result = $books->create($request->user(), $request->validated(), $request->file('cover'));

        return ApiResponse::data((new BookResource($result))->resolve(), status: 201);
    }

    public function update(BookRequest $request, Book $book, BookService $books): JsonResponse
    {
        Gate::authorize('update', $book);
        $result = $books->update($request->user(), $book, $request->validated(), $request->file('cover'));

        return ApiResponse::data((new BookResource($result))->resolve());
    }

    public function destroy(Request $request, Book $book, BookService $books): JsonResponse
    {
        Gate::authorize('delete', $book);
        $request->validate(['confirmed' => ['required', 'accepted']]);
        $books->archive($request->user(), $book);

        return ApiResponse::data();
    }

    public function restore(Request $request, int $book, BookService $books): JsonResponse
    {
        Gate::authorize('viewArchived', Book::class);
        $data = $request->validate([
            'primary_author_id' => ['sometimes', 'required', 'integer', 'min:1'],
            'co_author_ids' => ['sometimes', 'array', 'list', 'max:3'],
            'co_author_ids.*' => ['integer', 'min:1', 'distinct'],
        ]);

        return ApiResponse::data((new BookResource($books->restore($request->user(), $book, $data)))->resolve());
    }
}
