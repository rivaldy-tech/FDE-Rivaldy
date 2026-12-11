<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Models\Book;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DesignedDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_visible_books_and_searches_them(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->signInAs('admin');
        Book::factory()->create(['title' => 'Buku Angkasa']);
        Book::factory()->create(['title' => 'Buku Laut']);

        Livewire::test(Dashboard::class)
            ->assertSee('Buku Angkasa')
            ->assertSee('Buku Laut')
            ->set('search', 'angkasa')
            ->assertSee('Buku Angkasa')
            ->assertDontSeeHtml('<td>Buku Laut')
            ->set('search', 'tidak ditemukan')
            ->assertSee('Buku tidak ditemukan');
    }

    public function test_viewer_sees_only_published_books_and_no_create_action(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->signInAs('viewer');
        Book::factory()->create(['title' => 'Buku Terbit', 'status' => Book::PUBLISHED, 'isbn' => '9780306406157', 'isbn_normalized' => '9780306406157']);
        Book::factory()->create(['title' => 'Buku Rahasia', 'status' => Book::DRAFT]);

        Livewire::test(Dashboard::class)
            ->assertSee('Buku Terbit')
            ->assertDontSee('Buku Rahasia')
            ->assertSee('Status koleksi')
            ->assertDontSee('Tambah buku')
            ->assertDontSee('Draf');
    }

    public function test_catalog_pages_keep_the_sidebar_navigation(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->signInAs('admin');

        foreach (['/admin', '/admin/books', '/admin/authors', '/admin/publishers'] as $url) {
            $response = $this->get($url)->assertOk();
            $dom = new \DOMDocument();
            @$dom->loadHTML($response->getContent());
            $xpath = new \DOMXPath($dom);
            $active = $xpath->query('//li[contains(concat(" ", normalize-space(@class), " "), " fi-sidebar-item ") and contains(concat(" ", normalize-space(@class), " "), " fi-active ")]/a[@aria-current="page"]');
            self::assertCount(1, $active, "One active sidebar item is expected on {$url}");
            self::assertSame($url, parse_url($active->item(0)->getAttribute('href'), PHP_URL_PATH));
        }
    }

    public function test_login_displays_designed_copy(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Selamat datang')->assertSee('Kata sandi');
    }
}
