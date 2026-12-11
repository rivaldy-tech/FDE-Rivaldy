<x-filament-panels::page>
    @php
        $data = $this->catalogData();
        $stats = $data['stats'];
        $books = $data['books'];
    @endphp
    <div class="buku-dashboard">
        @can('View:Dashboard')
            @if ($stats)
                <div class="buku-stats" aria-label="Ringkasan koleksi">
                    @foreach ([['Total buku', 'books', 'Buku dalam katalog', '▤'], ['Penulis', 'authors', 'Penulis terdaftar', '♙'], ['Penerbit', 'publishers', 'Penerbit terdaftar', '▣']] as [$label, $key, $description, $icon])
                        <section class="buku-stat"><span class="buku-stat-icon" aria-hidden="true">{{ $icon }}</span><div><h2>{{ $label }}</h2><p class="buku-count">{{ $stats['counts'][$key] }}</p></div><p class="buku-stat-description">{{ $description }}</p></section>
                    @endforeach
                </div>
            @else
                <div class="buku-notice" role="status">Statistik tidak tersedia. <button type="button" wire:click="$refresh">Coba lagi</button></div>
            @endif
        @endcan
        <div class="buku-content-grid">
            @can('viewAny', App\Models\Book::class)
                <section class="buku-list" aria-labelledby="recent-books-title">
                    <div class="buku-list-heading"><div><h2 id="recent-books-title">Buku terbaru</h2><p>Cari dan kelola koleksi Anda dengan mudah.</p></div>
                        @can('create', App\Models\Book::class)<a class="buku-button" href="{{ App\Filament\Resources\BookResource::getUrl('create') }}">+ Tambah buku</a>@endcan
                    </div>
                    <label class="buku-search"><span class="fi-sr-only">Cari judul atau ISBN</span><input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari judul atau ISBN" maxlength="100"></label>
                    <div wire:loading.delay wire:target="search" role="status">Mencari buku...</div>
                    @if ($data['error'])
                        <div class="buku-empty" role="alert">Daftar buku tidak tersedia. <button type="button" wire:click="$refresh">Coba lagi</button></div>
                    @else
                        <div class="buku-table-wrap"><table><thead><tr><th>Judul buku</th><th>Penulis</th><th>Penerbit</th><th>Aksi</th></tr></thead><tbody>
                            @forelse ($books as $book)
                                <tr><td>{{ $book->title }}<small>{{ $book->isbn }}</small></td><td>{{ $book->authors->pluck('name')->join(', ') ?: '—' }}</td><td>{{ $book->publisher?->name ?? '—' }}</td><td>@can('view', $book)<a href="{{ App\Filament\Resources\BookResource::getUrl('view', ['record' => $book]) }}">Lihat</a>@endcan</td></tr>
                            @empty
                                <tr><td colspan="4"><div class="buku-empty"><span class="buku-empty-icon" aria-hidden="true">▤</span><strong>{{ $this->search ? 'Buku tidak ditemukan' : 'Belum ada buku' }}</strong><p>{{ $this->search ? 'Coba kata kunci lain.' : 'Tambahkan buku pertama untuk mulai mengelola koleksi.' }}</p></div></td></tr>
                            @endforelse
                        </tbody></table></div>
                    @endif
                </section>
            @endcan
            @can('View:Dashboard')
                @if ($stats)
                    <div class="buku-aside">
                        <section class="buku-status" aria-labelledby="buku-status-title"><h2 id="buku-status-title">Status koleksi</h2><p>Pantau progres buku Anda.</p><dl>
                            @foreach (['published' => 'Terbit', 'draft' => 'Draf', 'archived' => 'Arsip'] as $key => $label)
                                @if (isset($stats['status'][$key]))
                                    <div><dt>
                                        @if (auth()->user()->can('viewAny', App\Models\Book::class) && ($key !== 'archived' || auth()->user()->can('viewArchived', App\Models\Book::class)))
                                            <a class="buku-status-link" href="{{ App\Filament\Resources\BookResource::getUrl('index', ['filters' => $key === 'archived' ? ['archive' => ['value' => 'archived']] : ['status' => ['value' => $key], 'archive' => ['value' => 'active']]]) }}">{{ $label }}</a>
                                        @else
                                            {{ $label }}
                                        @endif
                                    </dt><dd>{{ $stats['status'][$key]['count'] }} ({{ $stats['status'][$key]['percentage'] }}%)</dd></div>
                                @endif
                            @endforeach
                        </dl></section>
                        @can('ViewDraft:Book')
                            <section class="buku-status" aria-labelledby="buku-chart-title">
                                <h2 id="buku-chart-title">Distribusi status buku</h2>
                                @if (array_sum(array_column($stats['status'], 'count')) === 0)
                                    <p>Belum ada data untuk grafik.</p>
                                @else
                                    @php($offset = 0)
                                    <svg class="buku-chart" viewBox="0 0 42 42" role="img" aria-label="Distribusi status buku; jumlah dan persentase tersedia pada rincian status koleksi">
                                        @foreach (['published' => ['Terbit', '#5b4fd2'], 'draft' => ['Draf', '#d99028'], 'archived' => ['Arsip', '#64748b']] as $key => [$label, $color])
                                            @php($segment = $stats['status'][$key] ?? ['count' => 0, 'percentage' => 0])
                                            <circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $color }}" stroke-width="6" pathLength="100" stroke-dasharray="{{ $segment['percentage'] }} {{ 100 - $segment['percentage'] }}" stroke-dashoffset="{{ -$offset }}" transform="rotate(-90 21 21)"><title>{{ $label }}: {{ $segment['count'] }} ({{ $segment['percentage'] }}%)</title></circle>
                                            @php($offset += $segment['percentage'])
                                        @endforeach
                                    </svg>
                                @endif
                            </section>
                        @endcan
                        <section class="buku-status buku-activity" aria-labelledby="buku-activity-title">
                            <h2 id="buku-activity-title">Aktivitas terbaru</h2>
                            <ul>
                                @forelse ($stats['recent_activity'] as $activity)
                                    <li>{{ $activity['type'] === 'book' ? 'Buku' : 'Penulis' }}:
                                        @if ($activity['type'] === 'book' && auth()->user()->can('View:Book'))
                                            <a href="{{ App\Filament\Resources\BookResource::getUrl('view', ['record' => $activity['id']]) }}">{{ $activity['name'] }}</a>
                                        @elseif ($activity['type'] === 'author' && auth()->user()->can('ViewAny:Author'))
                                            <a href="{{ App\Filament\Resources\AuthorResource::getUrl('index') }}">{{ $activity['name'] }}</a>
                                        @else
                                            {{ $activity['name'] }}
                                        @endif
                                        · {{ $activity['event'] === 'created' ? 'Dibuat' : 'Diperbarui' }} · <time datetime="{{ $activity['at'] }}">{{ \Illuminate\Support\Carbon::parse($activity['at'])->diffForHumans() }}</time></li>
                                @empty
                                    <li>Belum ada aktivitas katalog.</li>
                                @endforelse
                            </ul>
                        </section>
                        <section class="buku-help"><span>MULAI DARI SINI</span><h2>Koleksi lebih rapi,<br>kerja lebih mudah.</h2><p>Lengkapi data penulis dan penerbit sebelum menambahkan buku.</p></section>
                    </div>
                @endif
            @endcan
        </div>
    </div>
</x-filament-panels::page>
