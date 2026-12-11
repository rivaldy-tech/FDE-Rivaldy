<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as LaravelTestCase;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

abstract class TestCase extends LaravelTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $default = $app['config']->get('database.default');
        $connection = $app['config']->get('database.connections.'.$default);

        if (($default !== 'sqlite' || $connection['database'] !== ':memory:')
            && ($default !== 'pgsql' || ! preg_match('/_test\z/', $connection['database'])
                || ! empty($connection['url']))) {
            throw new RuntimeException('Use in-memory SQLite or a dedicated PostgreSQL database ending in _test.');
        }

        return $app;
    }

    protected function signInAs(string $role): User
    {
        Auth::forgetGuards();
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user, 'web');

        return $user;
    }
}
