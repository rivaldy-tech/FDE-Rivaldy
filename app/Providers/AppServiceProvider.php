<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookAudit;
use App\Models\Publisher;
use App\Models\Role;
use App\Models\User;
use App\Observers\CatalogObserver;
use App\Policies\RolePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Role::class, RolePolicy::class);

        foreach ([Book::class, Author::class, Publisher::class, BookAudit::class] as $model) {
            $model::observe(CatalogObserver::class);
        }

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip()));

        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $normalized = is_string($email) ? User::normalizeEmail(substr($email, 0, 254)) : '';

            return [
                Limit::perMinute(20)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('login:'.hash('sha256', $normalized.'|'.$request->ip())),
            ];
        });

    }
}
