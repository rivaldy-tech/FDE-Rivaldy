<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\AuthorResource\Pages\EditAuthor;
use App\Models\Author;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AuthorPhotoEditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->signInAs('admin');
        Storage::fake('public');
    }

    public function test_existing_photo_is_visible_downloadable_and_preserved_on_edit(): void
    {
        Storage::disk('public')->put('authors/photo.jpg', 'photo content');
        $author = Author::factory()->create(['photo_path' => 'authors/photo.jpg']);

        Livewire::test(EditAuthor::class, ['record' => $author->getRouteKey()])
            ->assertSee('Foto saat ini')
            ->assertSee('Unduh foto saat ini')
            ->assertSee('authors/photo.jpg')
            ->call('downloadPhoto')->assertFileDownloaded('photo.jpg');

        Livewire::test(EditAuthor::class, ['record' => $author->getRouteKey()])
            ->set('data.name', 'Nama yang diperbarui')->assertSet('data.name', 'Nama yang diperbarui')->call('save')->assertHasNoErrors();
        self::assertSame('Nama yang diperbarui', $author->fresh()->name);
        self::assertSame('authors/photo.jpg', $author->fresh()->photo_path);
        Storage::disk('public')->assertExists('authors/photo.jpg');
    }

    public function test_missing_photo_shows_message_instead_of_broken_image(): void
    {
        $author = Author::factory()->create(['photo_path' => 'authors/missing.jpg']);
        Livewire::test(EditAuthor::class, ['record' => $author->getRouteKey()])
            ->assertSee('Foto yang tersimpan tidak dapat ditemukan')
            ->assertDontSee('Unduh foto saat ini');
    }
}
