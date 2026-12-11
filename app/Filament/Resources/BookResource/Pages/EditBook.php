<?php

declare(strict_types=1);

namespace App\Filament\Resources\BookResource\Pages;

use App\Exceptions\ApiProblem;
use App\Filament\Resources\BookResource;
use App\Filament\Support\HandlesProblems;
use App\Http\Requests\BookRequest;
use App\Models\Book;
use App\Services\BookService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;

class EditBook extends EditRecord
{
    use HandlesProblems;

    protected static string $resource = BookResource::class;

    #[Locked]
    public ?string $conflictVersion = null;

    #[Locked]
    public string $loadedVersion = '';

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $book = $this->record->load('assignments')->loadMax('audits as latest_audit_id', 'id');
        $data['primary_author_id'] = $book->assignments->firstWhere('role', 'author')?->author_id;
        $data['co_author_ids'] = $book->assignments->where('role', 'co-author')->pluck('author_id')->all();
        $this->loadedVersion = $book->version();
        $data['version'] = $this->loadedVersion;
        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // Overwrite is only ever sent from the separately confirmed action.
        unset($data['overwrite']);
        $data['version'] = $this->loadedVersion;
        $data = Validator::make($data, (new BookRequest())->rules())->validate();
        try {
            return app(BookService::class)->update(auth()->user(), $record, $data, $data['cover'] ?? null);
        } catch (ApiProblem $problem) {
            if ($problem->errorCode !== 'BOOK_STALE') {
                return $this->perform(fn () => throw $problem);
            }
            $this->registerConflict($problem);
            $this->mountAction('overwrite');
            $this->halt();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('overwrite')->label('Tinjau benturan dan overwrite')->visible(fn () => $this->conflictVersion !== null)
                ->color('warning')->requiresConfirmation()->modalHeading('Buku telah berubah')
                ->modalDescription(fn (): string => $this->conflictDescription())
                ->modalSubmitActionLabel('Ya, timpa perubahan terbaru')
                ->modalCancelActionLabel('Kembali meninjau')
                ->action(function (): void {
                    $this->authorizeAccess();
                    Gate::authorize('update', $this->record);
                    abort_unless($this->conflictVersion !== null, 409);
                    $data = $this->form->getState();
                    $data['version'] = $this->conflictVersion;
                    $data['overwrite'] = true;
                    $data = Validator::make($data, (new BookRequest())->rules())->validate();
                    try {
                        app(BookService::class)->update(auth()->user(), $this->record, $data, $data['cover'] ?? null);
                    } catch (ApiProblem $problem) {
                        if ($problem->errorCode !== 'BOOK_STALE') {
                            $this->perform(fn () => throw $problem);
                            return;
                        }
                        $this->registerConflict($problem);
                        Notification::make()->warning()->title('Buku berubah lagi. Periksa dan konfirmasi ulang.')->persistent()->send();
                        return;
                    }
                    $this->conflictVersion = null;
                    Notification::make()->success()->title('Perubahan disimpan dan overwrite dicatat')->send();
                    $this->redirect(BookResource::getUrl('view', ['record' => $this->record]));
                }),
            Action::make('reviewLatest')->label('Muat versi terbaru')->visible(fn () => $this->conflictVersion !== null)
                ->requiresConfirmation()->modalDescription('Perubahan pada formulir ini akan dibuang dan diganti versi terbaru.')
                ->action(function (): void {
                    $this->authorizeAccess();
                    $this->record = Book::query()->withCatalog()->findOrFail($this->record->id);
                    Gate::authorize('update', $this->record);
                    $this->form->fill($this->mutateFormDataBeforeFill($this->record->attributesToArray()));
                    $this->conflictVersion = null;
                }),
        ];
    }

    private function registerConflict(ApiProblem $problem): void
    {
        $version = $problem->details['version'] ?? null;
        abort_unless(is_string($version) && preg_match('/\A[a-f0-9]{64}\z/', $version), 409);
        $this->conflictVersion = $version;
        Notification::make()->warning()->title('Buku telah diubah orang lain')->body('Tinjau versi terbaru atau konfirmasi overwrite.')->persistent()->send();
    }

    private function conflictDescription(): string
    {
        $latest = Book::query()->findOrFail($this->record->id);
        Gate::authorize('update', $latest);
        $audit = $latest->audits()->latest('id')->first();
        $fields = $audit ? implode(', ', array_keys($audit->changes ?? [])) : 'tidak tersedia';
        return 'Perubahan terbaru: '.($latest->updated_at?->format('d M Y H:i:s') ?? 'tidak tersedia').'. Bidang pada audit terbaru: '.$fields.'. Konfirmasi untuk menimpa dengan isi formulir Anda.';
    }
}
