<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\ApiResponse;
use App\Http\Requests\AuthorFilterRequest;
use App\Http\Requests\AuthorRequest;
use App\Http\Requests\BookFilterRequest;
use App\Http\Resources\AuthorResource;
use App\Http\Resources\BookResource;
use App\Models\Author;
use App\Models\Book;
use App\Queries\AuthorSearch;
use App\Queries\BookSearch;
use App\Services\AuthorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class AuthorController
{
    public function index(AuthorFilterRequest $request, AuthorSearch $search): JsonResponse
    {
        Gate::authorize('viewAny', Author::class);
        $counts = Author::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
        $primary = (int) $counts->get(Author::PRIMARY, 0);
        $coauthor = (int) $counts->get(Author::COAUTHOR, 0);

        return ApiResponse::page($search->page($request->user(), $request->validated()), AuthorResource::class, [
            'counts' => ['total' => $primary + $coauthor, 'author' => $primary, 'co-author' => $coauthor],
        ]);
    }

    public function show(Request $request, Author $author, BookSearch $search): JsonResponse
    {
        Gate::authorize('view', $author);
        $author->loadCount(['books' => fn (Builder $books) => $books->visibleTo($request->user())]);

        $data = (new AuthorResource($author))->resolve();
        $meta = [];
        if ($request->user()->can('viewAny', Book::class)) {
            $books = $search->page($request->user(), [
                'authors' => [['id' => $author->id, 'mode' => 'any']],
            ]);
            $data['books'] = BookResource::collection($books->items())->resolve();
            $meta['books_next_cursor'] = $books->nextCursor()?->encode();
        }

        return ApiResponse::data($data, $meta);
    }

    public function books(BookFilterRequest $request, Author $author, BookSearch $search): JsonResponse
    {
        Gate::authorize('view', $author);
        Gate::authorize('viewAny', Book::class);
        $filters = $request->validated();
        $filters['authors'][] = ['id' => $author->id, 'mode' => 'any'];

        return ApiResponse::page($search->page($request->user(), $filters), BookResource::class);
    }

    public function store(AuthorRequest $request, AuthorService $authors): JsonResponse
    {
        Gate::authorize('create', Author::class);
        [$author, $duplicateName] = $authors->create(
            $request->user(),
            Arr::except($request->validated(), ['photo', 'remove_photo', 'acknowledge_impact']),
            $request->file('photo'),
        );

        return ApiResponse::data(
            (new AuthorResource($author))->resolve(),
            $duplicateName ? ['warnings' => ['AUTHOR_NAME_EXISTS']] : [],
            201,
        );
    }

    public function update(AuthorRequest $request, Author $author, AuthorService $authors): JsonResponse
    {
        Gate::authorize('update', $author);
        $result = $authors->update($request->user(), $author, $request->validated(), $request->file('photo'));

        return ApiResponse::data((new AuthorResource($result))->resolve());
    }

    public function destroy(Request $request, Author $author, AuthorService $authors): JsonResponse
    {
        if (Gate::allows('delete', $author)) {
            $request->validate(['confirmed' => ['sometimes', 'boolean'], 'detach_coauthors' => ['sometimes', 'boolean']]);
        }

        $authors->delete($request->user(), $author, $request->boolean('confirmed'), $request->boolean('detach_coauthors'));

        return ApiResponse::data();
    }
}
