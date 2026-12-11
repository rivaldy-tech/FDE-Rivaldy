<x-filament-widgets::widget>
    <x-filament::section heading="Aktivitas terbaru">
        @php($activityEntries = $this->getActivity())
        @if ($activityEntries === null)
            <p role="alert">Aktivitas tidak tersedia. Muat ulang halaman untuk mencoba lagi.</p>
        @else
        <ul class="space-y-2">
            @forelse ($activityEntries as $activity)
                <li>{{ $activity['type'] === 'book' ? 'Buku' : 'Penulis' }}: {{ $activity['name'] }} · {{ $activity['event'] === 'created' ? 'Dibuat' : 'Diperbarui' }} · <time datetime="{{ $activity['at'] }}">{{ \Illuminate\Support\Carbon::parse($activity['at'])->diffForHumans() }}</time></li>
            @empty
                <li>Belum ada aktivitas.</li>
            @endforelse
        </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
