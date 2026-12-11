<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\ApiResponse;
use App\Http\Requests\PublisherRequest;
use App\Http\Resources\PublisherResource;
use App\Models\Publisher;
use App\Queries\CatalogSearch;
use App\Services\PublisherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PublisherController
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Publisher::class);
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'per_page' => ['integer', 'between:1,50'],
            'cursor' => ['nullable', 'string', 'max:2048'],
        ]);
        $query = Publisher::query();
        if (isset($data['q'])) {
            CatalogSearch::contains($query, 'publishers.name', $data['q']);
        }

        $page = $query->orderBy('name')->orderBy('id')->cursorPaginate(
            (int) ($data['per_page'] ?? 20),
            cursor: CatalogSearch::cursor($data['cursor'] ?? null, ['name' => 'text', 'id' => 'int']),
        );

        return ApiResponse::page($page, PublisherResource::class);
    }

    public function show(Publisher $publisher): JsonResponse
    {
        Gate::authorize('view', $publisher);

        return ApiResponse::data((new PublisherResource($publisher))->resolve());
    }

    public function store(PublisherRequest $request, PublisherService $publishers): JsonResponse
    {
        Gate::authorize('create', Publisher::class);
        $publisher = $publishers->save($request->user(), null, $request->validated());

        return ApiResponse::data((new PublisherResource($publisher))->resolve(), status: 201);
    }

    public function update(PublisherRequest $request, Publisher $publisher, PublisherService $publishers): JsonResponse
    {
        Gate::authorize('update', $publisher);
        $result = $publishers->save($request->user(), $publisher, $request->validated());

        return ApiResponse::data((new PublisherResource($result))->resolve());
    }

    public function destroy(Request $request, Publisher $publisher, PublisherService $publishers): JsonResponse
    {
        $publishers->delete($request->user(), $publisher);

        return ApiResponse::data();
    }
}
