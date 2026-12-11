<?php

declare(strict_types=1);

namespace App\Filament\Resources\BookResource\Pages;

use App\Filament\Resources\BookResource;
use App\Filament\Support\HandlesProblems;
use App\Http\Requests\BookRequest;
use App\Services\BookService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class CreateBook extends CreateRecord
{
    use HandlesProblems;
    protected static string $resource = BookResource::class;
    protected function handleRecordCreation(array $data): Model
    {
        $rules = (new BookRequest())->rules();
        $rules['version'] = ['prohibited'];
        $rules['overwrite'] = ['prohibited'];
        $rules['primary_author_id'] = ['required','integer','min:1'];
        $data = Validator::make($data, $rules)->validate();
        return $this->perform(fn () => app(BookService::class)->create(auth()->user(), $data, $data['cover'] ?? null));
    }
}
