<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_catalog_writes_validate_assignments_and_audit_conflicts(): void
    {
        $this->signInAs('admin');
        $payload = $this->bookPayload();
        $coauthors = Author::factory()->coauthor()->count(4)->create()->modelKeys();

        $this->postJson('/api/v1/books', array_replace($payload, ['isbn' => '9783161484101']))
            ->assertUnprocessable()->assertJsonPath('error.code', 'VALIDATION_ERROR');
        $this->postJson('/api/v1/books', [...$payload, 'co_author_ids' => $coauthors])->assertUnprocessable();
        $this->postJson('/api/v1/books', [...$payload, 'co_author_ids' => [$payload['primary_author_id']]])->assertUnprocessable();
        $this->postJson('/api/v1/books', array_replace($payload, ['primary_author_id' => $coauthors[0]]))->assertUnprocessable();

        $data = $this->postJson('/api/v1/books', [...$payload, 'co_author_ids' => array_slice($coauthors, 0, 3)])
            ->assertCreated()->assertJsonCount(3, 'data.co_authors')
            ->assertJsonPath('data.isbn_normalized', '9783161484100')->json('data');

        $path = '/api/v1/books/'.$data['id'];
        $this->patchJson($path, ['version' => $data['version']])->assertOk();
        $this->assertDatabaseCount('book_audits', 2);
        $latest = $this->patchJson($path, ['version' => $data['version'], 'title' => 'Changed'])
            ->assertOk()->json('data.version');
        $this->patchJson($path, ['version' => $data['version'], 'title' => 'Stale'])
            ->assertConflict()->assertJsonPath('error.code', 'BOOK_STALE')->assertJsonPath('error.details.version', $latest);
        $this->patchJson($path, ['version' => $latest, 'title' => 'Overwrite', 'overwrite' => true])->assertOk();
        $this->assertDatabaseHas('book_audits', ['book_id' => $data['id'], 'event' => 'overwritten']);
        $this->postJson('/api/v1/books', array_replace($payload, ['isbn' => '9783161484100']))->assertUnprocessable();
    }

    public function test_archive_restores_slots_and_rejects_an_active_isbn_conflict(): void
    {
        $this->signInAs('admin');
        $payload = $this->bookPayload();
        $id = $this->postJson('/api/v1/books', $payload)->assertCreated()->json('data.id');
        $path = '/api/v1/books/'.$id;

        $this->deleteJson($path)->assertUnprocessable();
        $this->deleteJson($path, ['confirmed' => true])->assertOk();
        $this->assertSoftDeleted('books', ['id' => $id]);
        $this->assertDatabaseMissing('book_authors', ['book_id' => $id]);
        $this->getJson('/api/v1/books/archived')->assertOk()->assertJsonPath('data.0.id', $id);
        $replacement = $this->postJson('/api/v1/books', $payload)->assertCreated()->json('data.id');
        $this->postJson($path.'/restore')->assertConflict()->assertJsonPath('error.code', 'ISBN_CONFLICT');
        $this->deleteJson('/api/v1/books/'.$replacement, ['confirmed' => true])->assertOk();
        $this->postJson($path.'/restore')->assertOk()->assertJsonPath('data.primary_author.id', $payload['primary_author_id']);
    }

    public function test_search_combines_filters_and_cursor_with_visibility(): void
    {
        $this->signInAs('admin');
        $payload = $this->bookPayload();
        $first = $this->postJson('/api/v1/books', $payload)->assertCreated()->json('data.id');
        $second = $this->postJson('/api/v1/books', array_replace($payload, ['isbn' => '9791090636071']))->assertCreated()->json('data.id');
        Book::factory()->create(['title' => $payload['title']]);

        $this->signInAs('viewer');
        $query = [
            'q' => $payload['title'], 'publisher_ids' => [$payload['publisher_id']],
            'authors' => [['id' => $payload['primary_author_id'], 'mode' => 'primary']],
            'min_price' => 1, 'max_price' => 25, 'per_page' => 1,
        ];
        $path = '/api/v1/books/search?';
        $cursor = $this->getJson($path.http_build_query($query))->assertOk()->assertJsonPath('data.0.id', $first)->json('meta.next_cursor');
        $this->getJson($path.http_build_query([...$query, 'cursor' => $cursor]))
            ->assertOk()->assertJsonPath('data.0.id', $second)->assertJsonPath('meta.next_cursor', null);
        $this->getJson($path.'q=9783161484100')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($path.'q=978-3-16-148410-0')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($path.'status=draft')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_editor_can_save_draft_but_not_publish(): void
    {
        $this->signInAs('editor');
        $payload = $this->bookPayload();
        $this->postJson('/api/v1/books', $payload)->assertForbidden();
        $this->postJson('/api/v1/books', array_replace($payload, ['status' => 'draft', 'isbn' => null]))
            ->assertCreated()->assertJsonPath('data.status', 'draft');
    }

    private function bookPayload(): array
    {
        return [
            'title' => 'A Shared Title',
            'isbn' => '978-3-16-148410-0',
            'status' => 'published',
            'publisher_id' => Publisher::factory()->create()->id,
            'primary_author_id' => Author::factory()->create()->id,
            'price' => '14.95',
        ];
    }
}
