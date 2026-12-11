<x-filament-panels::page>
    <div class="space-y-4">
        <p>Peran: {{ auth()->user()->getRoleNames()->join(', ') }}</p>
        @if (auth()->user()->avatar)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(auth()->user()->avatar) }}" alt="Avatar profil saat ini" class="h-24 w-24 rounded-full object-cover">
        @else
            <p>Belum ada avatar.</p>
        @endif
        <form wire:submit="save" class="space-y-4">
            {{ $this->form }}
            <x-filament::button type="submit">Simpan profil</x-filament::button>
        </form>
    </div>
</x-filament-panels::page>
