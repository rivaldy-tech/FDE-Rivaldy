<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_is_idempotent_and_keeps_the_existing_password(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email_normalized', 'admin@gits.id')->firstOrFail();
        self::assertTrue(Hash::check('ExampleOnly-ChangeMe-2026!', $admin->password));

        $admin->update(['password' => 'changed-password']);
        $this->seed(DatabaseSeeder::class);
        self::assertTrue(Hash::check('changed-password', $admin->fresh()->password));
        self::assertTrue($admin->fresh()->hasRole('super_admin'));
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('roles', 4);
    }

    public function test_sanctum_issues_authenticates_and_revokes_the_current_token(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => ' ADMIN@GITS.ID ',
            'password' => 'ExampleOnly-ChangeMe-2026!',
            'device_name' => 'test-client',
        ])->assertOk()->assertJsonPath('data.user.roles.0', 'super_admin')->json('data.token');

        self::assertIsString($token);
        [, $plain] = explode('|', $token, 2);
        $this->assertDatabaseHas('personal_access_tokens', ['token' => hash('sha256', $plain)]);
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$token])
            ->assertOk()->assertJsonPath('data.email', 'admin@gits.id');

        Auth::forgetGuards();
        $this->postJson('/api/v1/auth/logout', headers: ['Authorization' => 'Bearer '.$token])->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
    }

    public function test_invalid_credentials_are_generic_and_inactive_users_are_denied(): void
    {
        $account = User::factory()->create(['is_active' => false, 'password' => 'known-local-password']);
        $this->postJson('/api/v1/auth/login', ['email' => $account->email, 'password' => 'known-local-password'])
            ->assertUnauthorized()->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
        $token = $account->createToken('test')->plainTextToken;
        $this->getJson('/api/v1/books', ['Authorization' => 'Bearer '.$token])
            ->assertForbidden()->assertJsonPath('error.code', 'ACCOUNT_INACTIVE');
    }

    public function test_expired_token_and_login_rate_limit(): void
    {
        $account = User::factory()->create();
        $token = $account->createToken('expired', ['*'], now()->subMinute())->plainTextToken;
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
        $credentials = ['email' => 'unknown@example.test', 'password' => 'wrong'];
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', $credentials)->assertUnauthorized();
        }
        $this->postJson('/api/v1/auth/login', $credentials)->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_stateful_login_returns_the_bmp_session_cookie(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@gits.id',
            'password' => 'ExampleOnly-ChangeMe-2026!',
            'mode' => 'session',
        ], ['Origin' => 'http://localhost'])
            ->assertOk()->assertCookie('bmp_session')->assertJsonMissingPath('data.token');

        Auth::forgetGuards();
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@gits.id',
            'password' => 'ExampleOnly-ChangeMe-2026!',
            'mode' => 'session',
        ])->assertUnprocessable()->assertJsonPath('error.code', 'SESSION_REQUIRED');
    }

    public function test_only_super_admin_can_replace_roles_and_the_change_is_audited(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $actor = $this->signInAs('admin');
        $target = User::factory()->create();
        $target->assignRole('viewer');
        $path = '/api/v1/users/'.$target->id.'/roles';

        $this->putJson($path, ['roles' => ['admin']])->assertForbidden();
        $super = $this->signInAs('super_admin');
        $this->putJson('/api/v1/users/'.$super->id.'/roles', ['roles' => ['viewer']])->assertForbidden();
        $this->putJson($path, ['roles' => ['unknown']])->assertUnprocessable();
        $this->putJson($path, ['roles' => ['editor', 'admin']])->assertOk();
        self::assertTrue($target->fresh()->hasAllRoles(['editor', 'admin']));
        self::assertFalse($target->fresh()->hasRole('viewer'));
        self::assertTrue($actor->fresh()->hasRole('admin'));
        $this->assertDatabaseHas('activity_log', [
            'subject_id' => $target->id, 'causer_id' => $super->id, 'event' => 'roles_changed',
        ]);
    }

    #[DataProvider('roleMatrix')]
    public function test_roles_protect_api_and_user_administration(string $role, bool $writes, bool $deletes, bool $managesUsers): void
    {
        $this->seed(RolePermissionSeeder::class);
        $actor = $this->signInAs($role);
        $draft = Book::factory()->create();

        $this->getJson('/api/v1/books')->assertOk()->assertJsonCount($writes ? 1 : 0, 'data');
        $this->getJson('/api/v1/books/'.$draft->id)->assertStatus($writes ? 200 : 404);
        $this->postJson('/api/v1/publishers', ['name' => 'RBAC Test'])->assertStatus($writes ? 201 : 403);
        $this->getJson('/api/v1/books/archived')->assertStatus($deletes ? 200 : 403);
        self::assertSame($deletes, $actor->can('Publish:Book'));
        self::assertSame($managesUsers, $actor->can('viewAny', User::class));
    }

    public static function roleMatrix(): array
    {
        return [
            'viewer' => ['viewer', false, false, false],
            'editor' => ['editor', true, false, false],
            'admin' => ['admin', true, true, false],
            'super admin' => ['super_admin', true, true, true],
        ];
    }
}
