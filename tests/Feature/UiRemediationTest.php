<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\BookResource\Pages\EditBook;
use App\Models\Author;
use App\Models\Book;
use App\Models\User;
use App\Queries\BookAuthorCriteria;
use App\Services\BookService;
use App\Services\ProfileService;
use App\Services\UserAccountService;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class UiRemediationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_moderation_is_authorized_and_audited(): void
    {
        $admin = $this->signInAs('admin');
        $target = User::factory()->create();
        app(ProfileService::class)->save($admin, $target, ['name' => 'Nama baru', 'email' => $target->email, 'bio' => 'Catatan']);
        $this->assertDatabaseHas('activity_log', ['causer_id' => $admin->id, 'subject_id' => $target->id, 'event' => 'profile_moderated']);
        app(ProfileService::class)->save($admin, $target, [], null, true);
        // No removal event is expected when there was no avatar to remove.
        $editor = $this->signInAs('editor');
        $this->expectException(AuthorizationException::class);
        app(ProfileService::class)->save($editor, $target, ['name' => 'Tidak sah']);
    }

    public function test_creation_defaults_to_viewer_and_account_access_is_audited(): void
    {
        $actor = $this->signInAs('super_admin');
        $target = app(UserAccountService::class)->create($actor, ['name' => 'User baru', 'email' => '  USER@example.test ', 'password' => 'long-password-123']);
        self::assertTrue($target->hasRole('viewer'));
        self::assertSame('user@example.test', $target->email);
        app(UserAccountService::class)->changeAccess($actor, $target, false, 'different-password-123');
        self::assertFalse($target->fresh()->is_active);
        $this->assertDatabaseHas('activity_log', ['subject_id' => $target->id, 'causer_id' => $actor->id, 'event' => 'access_updated']);
        $admin = $this->signInAs('admin');
        $this->expectException(AuthorizationException::class);
        app(UserAccountService::class)->changeAccess($admin, $target, true, null);
    }

    public function test_author_criteria_combine_with_and_and_validate_modes(): void
    {
        $this->signInAs('admin');
        $primary = Author::factory()->create();
        $coauthor = Author::factory()->coauthor()->create();
        $first = Book::factory()->create();
        $second = Book::factory()->create();
        $first->assignments()->delete();
        $second->assignments()->delete();
        $first->assignments()->createMany([
            ['author_id' => $primary->id, 'role' => 'author', 'position' => 0],
            ['author_id' => $coauthor->id, 'role' => 'co-author', 'position' => 1],
        ]);
        $second->assignments()->create(['author_id' => $primary->id, 'role' => 'author', 'position' => 0]);
        $ids = BookAuthorCriteria::apply(Book::query(), [['id' => $primary->id, 'mode' => 'any'], ['id' => $coauthor->id, 'mode' => 'coauthor']])->pluck('id')->all();
        self::assertSame([$first->id], $ids);
        self::assertSame(0, BookAuthorCriteria::apply(Book::query(), [['id' => $primary->id, 'mode' => 'coauthor']])->count());
        $this->expectException(ValidationException::class);
        BookAuthorCriteria::apply(Book::query(), [['id' => $primary->id, 'mode' => 'invalid']]);
    }

    public function test_restore_can_explicitly_clear_all_coauthors(): void
    {
        $actor = $this->signInAs('admin');
        $book = Book::factory()->create();
        $coauthor = Author::factory()->coauthor()->create();
        $book->assignments()->create(['author_id' => $coauthor->id, 'role' => 'co-author', 'position' => 1]);
        app(BookService::class)->archive($actor, $book);
        $restored = app(BookService::class)->restore($actor, $book->id, ['co_author_ids' => []]);
        self::assertSame(1, $restored->assignments()->count());
        self::assertSame(0, $restored->assignments()->where('role', 'co-author')->count());
    }

    public function test_stale_edit_requires_explicit_overwrite_action_and_audits_it(): void
    {
        $actor = $this->signInAs('admin');
        $book = Book::factory()->create()->fresh()->loadMax('audits as latest_audit_id', 'id');
        $page = Livewire::test(EditBook::class, ['record' => $book->getRouteKey()]);
        app(BookService::class)->update($actor, $book, ['version' => $book->version(), 'title' => 'Perubahan lain'], null);
        $page->set('data.title', 'Versi saya')->call('save');
        self::assertSame('Perubahan lain', $book->fresh()->title);
        $this->assertDatabaseMissing('book_audits', ['book_id' => $book->id, 'event' => 'overwritten']);
        $page->assertSet('data.title', 'Versi saya');
        $page->callMountedAction();
        self::assertSame('Versi saya', $book->fresh()->title);
        $this->assertDatabaseHas('book_audits', ['book_id' => $book->id, 'event' => 'overwritten']);
    }
}
