<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\CursorPaginator;

class ApiResponse
{
    public static function data(mixed $data = null, array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data, 'meta' => (object) $meta], $status);
    }

    public static function page(CursorPaginator $page, string $resource, array $meta = []): JsonResponse
    {
        return self::data($resource::collection($page->items())->resolve(), [
            'per_page' => $page->perPage(),
            'next_cursor' => $page->nextCursor()?->encode(),
            'prev_cursor' => $page->previousCursor()?->encode(),
            ...$meta,
        ]);
    }

    public static function error(int $status, string $code, string $message, ?array $details = null, array $headers = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => ['code' => $code, 'message' => $message, 'details' => $details],
        ], $status, $headers);
    }
}
