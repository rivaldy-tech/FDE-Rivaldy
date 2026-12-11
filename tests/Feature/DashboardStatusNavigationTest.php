<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\BookResource\Pages\ListBooks;
use App\Models\Book;
use Database\Seeders\RolePermissionSeeder;
use DOMDocument;
use DOMXPath;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardStatusNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_status_links_open_the_correct_filtered_list(): void
    {
        $this->signInAs('admin');
        $draft = Book::factory()->create(['title' => 'Draf navigasi']);
        $published = Book::factory()->create(['title' => 'Terbit navigasi', 'status' => Book::PUBLISHED, 'isbn' => '9780306406157', 'isbn_normalized' => '9780306406157']);
        $archived = Book::factory()->create(['title' => 'Arsip navigasi']);
        $archived->delete();

        foreach (['Draf' => [$draft, [$published, $archived]], 'Terbit' => [$published, [$draft, $archived]], 'Arsip' => [$archived, [$draft, $published]]] as $label => [$expected, $hidden]) {
            $query = $this->statusLinkQuery($label);
            Livewire::withQueryParams($query)->test(ListBooks::class)
                ->assertCanSeeTableRecords([$expected])->assertCanNotSeeTableRecords($hidden);
        }
    }

    public function test_viewer_only_sees_published_link_and_cannot_use_other_filters_to_reveal_books(): void
    {
        $this->signInAs('viewer');
        $draft = Book::factory()->create(['title' => 'Draf rahasia']);
        $published = Book::factory()->create(['title' => 'Terbit untuk viewer', 'status' => Book::PUBLISHED, 'isbn' => '9780306406157', 'isbn_normalized' => '9780306406157']);
        $archived = Book::factory()->create(['title' => 'Arsip rahasia', 'status' => Book::PUBLISHED, 'isbn' => '9780132350884', 'isbn_normalized' => '9780132350884']);
        $archived->delete();

        $html = $this->get('/admin')->assertOk()->getContent();
        $xpath = $this->xpath($html);
        self::assertSame(0, $xpath->query('//a[contains(@class, "buku-status-link") and (normalize-space(.)="Draf" or normalize-space(.)="Arsip")]')->length);
        Livewire::withQueryParams($this->statusLinkQuery('Terbit'))->test(ListBooks::class)
            ->assertCanSeeTableRecords([$published])->assertCanNotSeeTableRecords([$draft, $archived]);
        Livewire::withQueryParams(['filters' => ['status' => ['value' => 'draft'], 'archive' => ['value' => 'archived']]])->test(ListBooks::class)
            ->assertCanNotSeeTableRecords([$draft, $archived]);
    }

    public function test_editor_sees_archived_count_without_a_link_to_restricted_records(): void
    {
        $this->signInAs('editor');
        $xpath = $this->xpath($this->get('/admin')->assertOk()->getContent());
        self::assertSame(0, $xpath->query('//a[contains(@class, "buku-status-link") and normalize-space(.)="Arsip"]')->length);
        self::assertSame(1, $xpath->query('//a[contains(@class, "buku-status-link") and normalize-space(.)="Draf"]')->length);
    }

    private function statusLinkQuery(string $label): array
    {
        $xpath = $this->xpath($this->get('/admin')->assertOk()->getContent());
        $links = $xpath->query('//a[contains(@class, "buku-status-link") and normalize-space(.)="'.$label.'"]');
        self::assertSame(1, $links->length);
        $url = $links->item(0)->getAttribute('href');
        self::assertSame('/admin/books', parse_url($url, PHP_URL_PATH));
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);

        return $query;
    }

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument();
        @$dom->loadHTML($html);

        return new DOMXPath($dom);
    }
}
