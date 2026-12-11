<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuthorResource\Pages;

use App\Filament\Resources\AuthorResource;
use App\Filament\Support\HandlesProblems;
use App\Http\Requests\AuthorRequest;
use App\Services\AuthorService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EditAuthor extends EditRecord
{
    use HandlesProblems;
    protected static string $resource = AuthorResource::class;
    public function downloadPhoto(): StreamedResponse
    {
        $record = $this->getRecord()->fresh();
        abort_unless($record, 404);
        Gate::authorize('update', $record);
        abort_unless($record->photo_path && Storage::disk('public')->exists($record->photo_path), 404);

        return Storage::disk('public')->download($record->photo_path);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $rules = (new AuthorRequest())->rules();
        $data = Validator::make($data, $rules)->validate();
        return $this->perform(fn () => app(AuthorService::class)->update(auth()->user(), $record, $data, $data['photo'] ?? null));
    }
}
