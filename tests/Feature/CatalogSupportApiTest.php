<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CatalogSupportApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_author_crud_and_role_change_impact(): void
    {
        $this->signInAs('admin');
        $author = $this->postJson('/api/v1/authors', [
            'name' => 'Primary Author', 'email' => ' First@Example.Test ', 'role' => 'author',
        ])->assertCreated()->assertJsonPath('data.email', 'first@example.test')->json('data');
        $id = $author['id'];
        $this->postJson('/api/v1/authors', ['name' => 'Another Person', 'email' => 'FIRST@example.test'])->assertUnprocessable();
        $this->postJson('/api/v1/authors', ['name' => 'Primary Author', 'email' => 'other@example.test'])
            ->assertCreated()->assertJsonPath('meta.warnings.0', 'AUTHOR_NAME_EXISTS');
        $book = $this->createBook((int) $id);

        $this->getJson('/api/v1/authors?role=author&q=first')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/v1/authors/'.$id.'/books')->assertOk()->assertJsonPath('data.0.id', $book);
        $this->getJson('/api/v1/authors?per_page=1&sort=books_count&direction=desc')
            ->assertOk()->assertJsonPath('data.0.id', $id)->assertJsonPath('data.0.books_count', 1);
        $this->deleteJson('/api/v1/authors/'.$id, ['confirmed' => true])->assertConflict()
            ->assertJsonPath('error.code', 'PRIMARY_AUTHOR_IN_USE');
        $this->assertDatabaseHas('activity_log', ['subject_id' => $id, 'event' => 'delete_blocked']);

        $this->patchJson('/api/v1/authors/'.$id, ['role' => 'co-author'])->assertConflict()
            ->assertJsonPath('error.details.books.0.id', $book);
        $this->patchJson('/api/v1/authors/'.$id, ['role' => 'co-author', 'acknowledge_impact' => true])
            ->assertOk()->assertJsonPath('data.role', 'co-author');
        $this->getJson('/api/v1/books/'.$book)->assertOk()->assertJsonPath('data.missing_primary_author', true);
        $this->deleteJson('/api/v1/authors/'.$id, ['confirmed' => true])->assertOk();
        $this->assertSoftDeleted('authors', ['id' => $id]);
    }

    public function test_coauthor_delete_requires_explicit_detach_and_keeps_the_book(): void
    {
        $this->signInAs('admin');
        $coauthor = Author::factory()->coauthor()->create();
        $book = $this->createBook(Author::factory()->create()->id, [$coauthor->id]);
        $path = '/api/v1/authors/'.$coauthor->id;

        $this->deleteJson($path)->assertUnprocessable()->assertJsonPath('error.code', 'CONFIRMATION_REQUIRED');
        $this->deleteJson($path, ['confirmed' => true])->assertConflict()->assertJsonPath('error.code', 'COAUTHOR_DETACH_REQUIRED');
        $this->deleteJson($path, ['confirmed' => true, 'detach_coauthors' => true])->assertOk();
        $this->assertDatabaseMissing('book_authors', ['book_id' => $book, 'author_id' => $coauthor->id]);
        $this->getJson('/api/v1/books/'.$book)->assertOk()->assertJsonCount(0, 'data.co_authors');
        $this->getJson($path)->assertNotFound();
    }

    public function test_publisher_delete_guard_includes_archived_books(): void
    {
        $this->signInAs('admin');
        $id = $this->postJson('/api/v1/publishers', ['name' => 'Original Press'])->assertCreated()->json('data.id');
        $path = '/api/v1/publishers/'.$id;
        $this->patchJson($path, ['name' => 'New Press'])->assertOk();
        $this->getJson('/api/v1/publishers/search?q=new')->assertOk()->assertJsonPath('data.0.id', $id);
        $book = Book::factory()->create(['publisher_id' => $id]);
        $this->deleteJson($path)->assertConflict()->assertJsonPath('error.code', 'PUBLISHER_IN_USE');
        $this->deleteJson('/api/v1/books/'.$book->id, ['confirmed' => true])->assertOk();
        $this->deleteJson($path)->assertConflict();

        $other = Publisher::factory()->create();
        $this->deleteJson('/api/v1/publishers/'.$other->id)->assertOk();
        $this->assertSoftDeleted($other);
    }

    public function test_dashboard_cache_tracks_catalog_changes_and_visibility(): void
    {
        $this->signInAs('admin');
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.status.draft.count', 0);
        $book = $this->createBook(Author::factory()->create()->id);
        $this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.counts.books', 1)->assertJsonPath('data.status.draft.count', 1);

        $this->signInAs('viewer');
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.counts.books', 0)
            ->assertJsonMissingPath('data.status.draft')->assertJsonMissingPath('data.status.archived');

        $this->signInAs('editor');
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.status.draft.count', 1);
        $this->deleteJson('/api/v1/books/'.$book, ['confirmed' => true])->assertForbidden();
    }

    public function test_profile_upload_and_moderation_enforce_permissions(): void
    {
        Storage::fake('public');
        $owner = $this->signInAs('viewer');
        $other = User::factory()->create();
        $this->patchJson('/api/v1/users/'.$other->id.'/profile', [
            'name' => 'Denied', 'email' => $other->email,
        ])->assertForbidden();
        $this->getJson('/api/v1/users/'.$other->id.'/profile')->assertOk()->assertJsonMissingPath('data.email');
        $this->patchJson('/api/v1/user/profile', ['name' => 'Updated', 'email' => $owner->email])
            ->assertOk()->assertJsonPath('data.name', 'Updated');

        $this->post('/api/v1/user/avatar', ['avatar' => UploadedFile::fake()->image('avatar.jpg', 100, 100)])
            ->assertUnprocessable();
        $this->post('/api/v1/user/avatar', ['avatar' => UploadedFile::fake()->image('avatar.jpg', 300, 300)])
            ->assertOk()->assertJsonPath('data.id', $owner->id);
        $path = $owner->fresh()->avatar;
        Storage::disk('public')->assertExists($path);

        $this->signInAs('admin');
        $this->deleteJson('/api/v1/users/'.$owner->id.'/avatar')->assertOk()->assertJsonPath('data.avatar_url', null);
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseHas('activity_log', ['subject_id' => $owner->id, 'event' => 'avatar_removed']);
    }

    public function test_errors_keep_a_safe_envelope_and_request_id_even_without_accept_header(): void
    {
        $this->get('/api/v1/books', ['X-Request-ID' => 'bmp-test-request'])
            ->assertUnauthorized()->assertHeader('X-Request-ID', 'bmp-test-request')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertExactJson([
                'success' => false,
                'error' => ['code' => 'UNAUTHENTICATED', 'message' => 'Authentication is required.', 'details' => null],
            ]);
        $this->get('/api/v1/unavailable-route')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
        $this->postJson('/api/v1/health')->assertMethodNotAllowed()->assertHeader('Allow');
        $this->call('POST', '/api/v1/auth/login', server: ['CONTENT_TYPE' => 'application/json'], content: '[invalid')
            ->assertBadRequest()->assertJsonPath('error.code', 'INVALID_JSON');
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('data.status', 'ok');
        $this->get('/up')->assertOk();

        Route::get('/api/v1/internal-error', static fn () => throw new RuntimeException('sensitive details'));
        config(['app.debug' => true]);
        $this->get('/api/v1/internal-error')->assertInternalServerError()->assertJsonPath('error.code', 'SERVER_ERROR')
            ->assertDontSee('sensitive details');
    }

    private function createBook(int $primary, array $coauthors = []): int
    {
        return $this->postJson('/api/v1/books', [
            'title' => 'Draft Entry', 'publisher_id' => Publisher::factory()->create()->id,
            'primary_author_id' => $primary, 'co_author_ids' => $coauthors,
        ])->assertCreated()->json('data.id');
    }
}
