<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AuthorController;
use App\Http\Controllers\Api\V1\BookController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PublisherController;
use App\Http\Controllers\Api\V1\UserRolesController;
use App\Http\Middleware\EnsureActiveUser;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use Illuminate\Support\Facades\Route;

Route::pattern('book', '[1-9][0-9]{0,17}');
Route::pattern('author', '[1-9][0-9]{0,17}');
Route::pattern('publisher', '[1-9][0-9]{0,17}');
Route::pattern('user', '[1-9][0-9]{0,17}');

Route::prefix('v1')->group(function (): void {
    Route::get('health', HealthController::class);
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', EnsureActiveUser::class, 'throttle:api'])->group(function (): void {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::put('users/{user}/roles', UserRolesController::class)->can('assignRoles', 'user');

        foreach (['user' => '', 'users/{user}' => '.other'] as $prefix => $suffix) {
            Route::get($prefix.'/profile', [ProfileController::class, 'show'])->name('profile.show'.$suffix);
            Route::match(['put', 'patch'], $prefix.'/profile', [ProfileController::class, 'update'])->name('profile.update'.$suffix);
            Route::post($prefix.'/avatar', [ProfileController::class, 'uploadAvatar'])->name('avatar.store'.$suffix);
            Route::delete($prefix.'/avatar', [ProfileController::class, 'deleteAvatar'])->name('avatar.destroy'.$suffix);
        }

        Route::get('books/search', [BookController::class, 'index'])->can('viewAny', Book::class);
        Route::get('books/archived', [BookController::class, 'archived'])->can('viewArchived', Book::class);
        Route::post('books/{book}/restore', [BookController::class, 'restore'])->can('viewArchived', Book::class);
        Route::apiResource('books', BookController::class)->middlewareFor('index', 'can:viewAny,'.Book::class)
            ->middlewareFor('store', 'can:create,'.Book::class)
            ->middlewareFor('update', 'can:update,book');

        Route::get('authors/search', [AuthorController::class, 'index'])->can('viewAny', Author::class);
        Route::get('authors/{author}/books', [AuthorController::class, 'books'])->name('authors.books')
            ->can('viewAny', Book::class);
        Route::apiResource('authors', AuthorController::class)->middlewareFor('index', 'can:viewAny,'.Author::class)
            ->middlewareFor('store', 'can:create,'.Author::class)
            ->middlewareFor('update', 'can:update,author');

        Route::get('publishers/search', [PublisherController::class, 'index']);
        Route::apiResource('publishers', PublisherController::class)
            ->middlewareFor('store', 'can:create,'.Publisher::class)
            ->middlewareFor('update', 'can:update,publisher');

        Route::get('dashboard', DashboardController::class);
    });
});
