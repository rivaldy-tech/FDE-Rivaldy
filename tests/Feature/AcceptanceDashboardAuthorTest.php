<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\AuthorResource\Pages\ListAuthors;
use App\Models\Author;
use App\Models\Book;
use App\Services\DashboardService;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AcceptanceDashboardAuthorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_sees_status_chart_percentages_and_activity(): void
    {
        $this->signInAs('admin');
        $this->mock(DashboardService::class)->shouldReceive('stats')->andReturn([
            'counts' => ['books' => 2, 'authors' => 1, 'publishers' => 1],
            'status' => [
                'published' => ['count' => 1, 'percentage' => 33.33],
                'draft' => ['count' => 1, 'percentage' => 33.33],
                'archived' => ['count' => 1, 'percentage' => 33.33],
            ],
            'recent_activity' => [
                ['type' => 'book', 'id' => 1, 'name' => 'Buku contoh', 'event' => 'created', 'at' => now()->toISOString()],
                ['type' => 'author', 'id' => 1, 'name' => 'Penulis contoh', 'event' => 'updated', 'at' => now()->toISOString()],
            ],
        ]);

        Livewire::test(Dashboard::class)->assertSee('Distribusi status buku')
            ->assertSee('Terbit: 1 (33.33%)')->assertSee('Draf: 1 (33.33%)')
            ->assertSee('Arsip: 1 (33.33%)')->assertSee('Aktivitas terbaru')
            ->assertSee('Buku contoh')->assertSee('Penulis contoh');
    }

    public function test_viewer_does_not_see_chart_or_non_published_statuses(): void
    {
        $this->signInAs('viewer');
        $this->mock(DashboardService::class)->shouldReceive('stats')->andReturn([
            'counts' => ['books' => 0, 'authors' => 0, 'publishers' => 0],
            'status' => ['published' => ['count' => 0, 'percentage' => 0]],
            'recent_activity' => [],
        ]);
        Livewire::test(Dashboard::class)->assertSee('Terbit')->assertSee('0 (0%)')
            ->assertDontSee('Distribusi status buku')->assertDontSee('Draf')->assertDontSee('Arsip')
            ->assertSee('Belum ada aktivitas katalog.');
    }

    public function test_admin_with_empty_catalog_sees_empty_chart_and_activity(): void
    {
        $this->signInAs('admin');
        $zero = ['count' => 0, 'percentage' => 0];
        $this->mock(DashboardService::class)->shouldReceive('stats')->andReturn([
            'counts' => ['books' => 0, 'authors' => 0, 'publishers' => 0],
            'status' => ['published' => $zero, 'draft' => $zero, 'archived' => $zero],
            'recent_activity' => [],
        ]);
        Livewire::test(Dashboard::class)->assertSee('Belum ada data untuk grafik.')
            ->assertSee('Belum ada aktivitas katalog.');
    }

    public function test_dashboard_renders_real_status_counts_and_visible_activity(): void
    {
        $this->signInAs('admin');
        Book::factory()->create(['title' => 'Buku Draf', 'status' => Book::DRAFT]);
        Book::factory()->create(['title' => 'Buku Terbit', 'status' => Book::PUBLISHED, 'isbn' => '9780306406157', 'isbn_normalized' => '9780306406157']);
        Book::factory()->create(['title' => 'Buku Arsip', 'status' => Book::DRAFT])->delete();
        Author::factory()->create(['name' => 'Penulis Aktivitas']);

        Livewire::test(Dashboard::class)->assertSee('Terbit: 1 (33.33%)')
            ->assertSee('Draf: 1 (33.33%)')->assertSee('Arsip: 1 (33.33%)')
            ->assertSee('Penulis Aktivitas')->assertSee('Buku Terbit')->assertDontSee('Buku Arsip');
    }

    public function test_author_role_filter_combines_with_search_and_can_be_cleared(): void
    {
        $this->signInAs('admin');
        $primary = Author::factory()->create(['name' => 'Sari Utama']);
        $coauthor = Author::factory()->coauthor()->create(['name' => 'Sari Pendamping']);
        $other = Author::factory()->create(['name' => 'Nama lain']);

        Livewire::test(ListAuthors::class)->searchTable('Sari')
            ->filterTable('role', Author::PRIMARY)
            ->assertCanSeeTableRecords([$primary])->assertCanNotSeeTableRecords([$coauthor, $other])
            ->filterTable('role', Author::COAUTHOR)
            ->assertCanSeeTableRecords([$coauthor])->assertCanNotSeeTableRecords([$primary, $other])
            ->searchTable('Tidak ada')->assertCountTableRecords(0)
            ->removeTableFilters()->searchTable('Sari')
            ->assertCanSeeTableRecords([$primary, $coauthor])->assertCanNotSeeTableRecords([$other]);
    }

    public function test_viewer_can_filter_across_paginated_authors_without_edit_access(): void
    {
        $this->signInAs('viewer');
        $authors = Author::factory()->count(12)->create();
        Author::factory()->coauthor()->count(3)->create();

        Livewire::test(ListAuthors::class)->filterTable('role', Author::PRIMARY)
            ->assertCountTableRecords(12)->assertTableActionHidden('edit', $authors->first())
            ->filterTable('role', Author::COAUTHOR)->assertCountTableRecords(3);
    }
}
