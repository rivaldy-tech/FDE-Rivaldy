@php
    $author = $getRecord();
    $photoExists = $author?->photo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($author->photo_path);
@endphp
<div>
    <p class="fi-fo-field-wrp-label" style="font-weight: 600; margin-bottom: 0.75rem;">Foto saat ini</p>
    @if ($photoExists)
        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($author->photo_path) }}" alt="Foto penulis {{ $author->name }}" style="width: 144px; height: 144px; object-fit: cover; border-radius: 0.75rem;">
        <button type="button" wire:click="downloadPhoto" wire:loading.attr="disabled" wire:target="downloadPhoto" style="display: inline-block; margin-top: 0.75rem; color: #493bb5; text-decoration: underline;">Unduh foto saat ini</button>
    @else
        <p role="status">Foto yang tersimpan tidak dapat ditemukan. Anda dapat mengunggah foto baru.</p>
    @endif
</div>
